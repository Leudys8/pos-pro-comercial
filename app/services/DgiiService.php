<?php
/**
 * Servicio de Integración DGII (Facturación Electrónica e-CF - República Dominicana)
 * Incluye:
 * - Secuencias e-NCF atómicas
 * - Generación de XML oficial <ECF> (incluyendo <InformacionReferencia> para 33/34) y <RFCE>
 * - Firma digital XMLDSig (SHA-256 / RSA-SHA256) con certificado .pfx/.p12
 * - Cliente HTTP REST (Semilla -> ValidarSemilla -> Recepción e-CF/RFCE -> Consulta TrackId)
 * - Modo simulación seguro mientras no haya certificado .pfx cargado
 */

class DgiiService {

    public const SUPPORTED_TYPES = [
        '31' => 'Factura de Crédito Fiscal e-CF',
        '32' => 'Factura de Consumo e-CF',
        '33' => 'Nota de Débito e-CF',
        '34' => 'Nota de Crédito e-CF',
        '44' => 'Comprobante Regímenes Especiales e-CF',
        '45' => 'Comprobante Gubernamental e-CF',
    ];

    public const TYPES_REQUIRING_RNC = ['31', '44', '45'];

    public static function getTypeName(string $ecfType): string {
        return self::SUPPORTED_TYPES[$ecfType] ?? 'Comprobante Electrónico e-CF';
    }

    /**
     * Endpoints oficiales de la DGII según ambiente ('test' = CerteCF, 'production' = ECF)
     */
    public static function getEndpoints(string $environment = 'test'): array {
        $envPath = $environment === 'production' ? 'ecf' : 'certecf';
        $baseAuth = "https://ecf.dgii.gov.do/{$envPath}/autenticacion/api/Autenticacion";
        $baseRecepcion = "https://ecf.dgii.gov.do/{$envPath}/recepcion/api/FacturasElectronicas";
        $baseConsulta = "https://ecf.dgii.gov.do/{$envPath}/consultaresultado/api/Consultas";
        $baseRfce = "https://fc.dgii.gov.do/{$envPath}/recepcionfc/api/Recepcion";
        $baseAprobacion = "https://ecf.dgii.gov.do/{$envPath}/aprobacioncomercial/api/AprobacionComercial";

        return [
            'environment'          => $environment,
            'semilla'              => "{$baseAuth}/Semilla",
            'validar_semilla'      => "{$baseAuth}/ValidarSemilla",
            'recepcion_ecf'        => $baseRecepcion,
            'recepcion_rfce'       => $baseRfce,
            'consulta_trackid'     => "{$baseConsulta}/Estado",
            'aprobacion_comercial' => $baseAprobacion,
            'qr_base'              => $environment === 'production'
                ? 'https://ecf.dgii.gov.do/ecf/ConsultaTimbre'
                : 'https://ecf.dgii.gov.do/certecf/ConsultaTimbre',
            'qr_fc_base'        => $environment === 'production'
                ? 'https://fc.dgii.gov.do/ecf/ConsultaTimbreFC'
                : 'https://fc.dgii.gov.do/certecf/ConsultaTimbreFC',
        ];
    }

    /**
     * Obtiene e incrementa de forma atómica el siguiente e-NCF autorizado (ej. E310000000001)
     */
    public static function nextEncf(PDO $pdo, int $businessId, string $ecfType): array {
        if (!isset(self::SUPPORTED_TYPES[$ecfType])) {
            throw new Exception("Tipo de comprobante e-CF no soportado: {$ecfType}");
        }

        $stmt = $pdo->prepare("
            SELECT * FROM dgii_sequences
            WHERE business_id = ? AND ecf_type = ? AND is_active = 1
            FOR UPDATE
        ");
        $stmt->execute([$businessId, $ecfType]);
        $seq = $stmt->fetch();

        if (!$seq) {
            $prefix = 'E' . $ecfType;
            $stmtIns = $pdo->prepare("
                INSERT INTO dgii_sequences (business_id, ecf_type, prefix, current_number, max_number, expiration_date, is_active)
                VALUES (?, ?, ?, 1, 100000, '2027-12-31', 1)
            ");
            $stmtIns->execute([$businessId, $ecfType, $prefix]);
            $nextNumber = 1;
            $expirationDate = '2027-12-31';
        } else {
            $nextNumber = (int)$seq['current_number'] + 1;
            if ($nextNumber > (int)$seq['max_number']) {
                throw new Exception("Secuencia e-NCF {$seq['prefix']} agotada. Solicite un nuevo rango en la DGII.");
            }
            $prefix = $seq['prefix'];
            $expirationDate = $seq['expiration_date'] ?: '2027-12-31';

            $stmtUpd = $pdo->prepare("UPDATE dgii_sequences SET current_number = ? WHERE id = ?");
            $stmtUpd->execute([$nextNumber, $seq['id']]);
        }

        $encf = $prefix . str_pad((string)$nextNumber, 10, '0', STR_PAD_LEFT);

        return [
            'encf'            => $encf,
            'expiration_date' => $expirationDate,
            'sequence_number' => $nextNumber,
        ];
    }

    /**
     * Construye la URL oficial del código QR para consulta de timbre DGII
     */
    public static function buildQrUrl(
        string $rncEmisor,
        string $encf,
        float $montoTotal,
        string $fechaEmision,
        string $environment = 'test',
        ?string $rncComprador = null,
        string $codigoSeguridad = '000000',
        string $ecfType = '32'
    ): string {
        $endpoints = self::getEndpoints($environment);
        $isRfce = ($ecfType === '32' && $montoTotal < 250000);
        $baseUrl = $isRfce ? $endpoints['qr_fc_base'] : $endpoints['qr_base'];

        $params = [
            'RncEmisor'       => preg_replace('/\D/', '', $rncEmisor),
            'ENCF'            => $encf,
            'MontoTotal'      => number_format($montoTotal, 2, '.', ''),
            'CodigoSeguridad' => $codigoSeguridad,
        ];
        if (!$isRfce) {
            $params['FechaEmision'] = $fechaEmision;
            if (!empty($rncComprador) && $rncComprador !== '000000000') {
                $params['RncComprador'] = preg_replace('/\D/', '', $rncComprador);
            }
        }
        return $baseUrl . '?' . http_build_query($params);
    }

    /**
     * Genera el XML siguiendo la estructura oficial <ECF> de la DGII
     */
    public static function buildEcfXml(array $business, array $sale, array $items, array $customer): string {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = false;
        $dom->preserveWhiteSpace = false;

        $root = $dom->createElement('ECF');
        $dom->appendChild($root);

        $encabezado = $dom->createElement('Encabezado');
        $root->appendChild($encabezado);
        $encabezado->appendChild($dom->createElement('Version', '1.0'));

        // 1. IdDoc
        $idDoc = $dom->createElement('IdDoc');
        $idDoc->appendChild($dom->createElement('TipoeCF', $sale['ecf_type']));
        $idDoc->appendChild($dom->createElement('eNCF', $sale['ecf_ncf']));
        $idDoc->appendChild($dom->createElement('FechaVencimientoSecuencia', date('d-m-Y', strtotime($sale['expiration_date'] ?? '2027-12-31'))));
        if ($sale['ecf_type'] === '34') {
            $idDoc->appendChild($dom->createElement('IndicadorNotaCredito', '1'));
        }
        $idDoc->appendChild($dom->createElement('IndicadorMontoGravado', '0'));
        $idDoc->appendChild($dom->createElement('TipoIngresos', '01'));
        $idDoc->appendChild($dom->createElement('TipoPago', ($sale['payment_method'] ?? 'cash') === 'credit' ? '2' : '1'));
        $encabezado->appendChild($idDoc);

        // 2. Emisor
        $emisor = $dom->createElement('Emisor');
        $emisor->appendChild($dom->createElement('RNCEmisor', preg_replace('/\D/', '', $business['rnc'] ?? '130999991')));
        $emisor->appendChild($dom->createElement('RazonSocialEmisor', htmlspecialchars($business['business_name'] ?? 'Comercial Pro', ENT_XML1, 'UTF-8')));
        if (!empty($business['trade_name'])) {
            $emisor->appendChild($dom->createElement('NombreComercial', htmlspecialchars($business['trade_name'], ENT_XML1, 'UTF-8')));
        }
        $emisor->appendChild($dom->createElement('DireccionEmisor', htmlspecialchars($business['address'] ?? 'Santo Domingo, RD', ENT_XML1, 'UTF-8')));
        $emisor->appendChild($dom->createElement('FechaEmision', date('d-m-Y')));
        $encabezado->appendChild($emisor);

        // 3. Comprador
        $comprador = $dom->createElement('Comprador');
        $rncComprador = preg_replace('/\D/', '', $customer['rnc_cedula'] ?? '');
        if (!empty($rncComprador) && $rncComprador !== '000000000') {
            $comprador->appendChild($dom->createElement('RNCComprador', $rncComprador));
        }
        $comprador->appendChild($dom->createElement('RazonSocialComprador', htmlspecialchars($customer['business_name'] ?? 'Consumidor Final', ENT_XML1, 'UTF-8')));
        $encabezado->appendChild($comprador);

        // 4. Totales (separando gravado 18%, 16% y exento 0%)
        $gravado18 = 0.0;
        $itbis18 = 0.0;
        $gravado16 = 0.0;
        $itbis16 = 0.0;
        $exento = 0.0;
        foreach ($items as $it) {
            $rate = isset($it['tax_rate']) ? (float)$it['tax_rate'] : 18.0;
            $sub = (float)($it['subtotal'] ?? 0);
            $tax = (float)($it['tax_amount'] ?? 0);
            if ($rate == 0.0) {
                $exento += $sub;
            } elseif ($rate == 16.0) {
                $gravado16 += $sub;
                $itbis16 += $tax;
            } else {
                $gravado18 += $sub;
                $itbis18 += $tax;
            }
        }
        $gravadoTotal = $gravado18 + $gravado16;
        $totalItbis = $itbis18 + $itbis16;

        $totales = $dom->createElement('Totales');
        if ($gravadoTotal > 0) {
            $totales->appendChild($dom->createElement('MontoGravadoTotal', number_format($gravadoTotal, 2, '.', '')));
        }
        if ($gravado18 > 0) {
            $totales->appendChild($dom->createElement('MontoGravadoI1', number_format($gravado18, 2, '.', '')));
        }
        if ($gravado16 > 0) {
            $totales->appendChild($dom->createElement('MontoGravadoI2', number_format($gravado16, 2, '.', '')));
        }
        if ($exento > 0) {
            $totales->appendChild($dom->createElement('MontoExento', number_format($exento, 2, '.', '')));
        }
        if ($gravado18 > 0) {
            $totales->appendChild($dom->createElement('ITBIS1', '18'));
        }
        if ($gravado16 > 0) {
            $totales->appendChild($dom->createElement('ITBIS2', '16'));
        }
        if ($totalItbis > 0) {
            $totales->appendChild($dom->createElement('TotalITBIS', number_format($totalItbis, 2, '.', '')));
        }
        if ($itbis18 > 0) {
            $totales->appendChild($dom->createElement('TotalITBIS1', number_format($itbis18, 2, '.', '')));
        }
        if ($itbis16 > 0) {
            $totales->appendChild($dom->createElement('TotalITBIS2', number_format($itbis16, 2, '.', '')));
        }
        $tipAmount = round((float)($sale['tip_amount'] ?? 0), 2);
        if ($tipAmount > 0) {
            $totales->appendChild($dom->createElement('MontoImpuestoAdicional', number_format($tipAmount, 2, '.', '')));
            $impAdicionales = $dom->createElement('ImpuestosAdicionales');
            $impAd = $dom->createElement('ImpuestoAdicional');
            $impAd->appendChild($dom->createElement('TipoImpuesto', '001'));
            $impAd->appendChild($dom->createElement('TasaImpuestoAdicional', '10'));
            $impAd->appendChild($dom->createElement('OtrosImpuestosAdicionales', number_format($tipAmount, 2, '.', '')));
            $impAdicionales->appendChild($impAd);
            $totales->appendChild($impAdicionales);
        }
        $totales->appendChild($dom->createElement('MontoTotal', number_format((float)$sale['total'], 2, '.', '')));
        $encabezado->appendChild($totales);

        // 5. DetallesItems
        $detalles = $dom->createElement('DetallesItems');
        $root->appendChild($detalles);

        foreach ($items as $idx => $item) {
            $rate = isset($item['tax_rate']) ? (float)$item['tax_rate'] : 18.0;
            $indFact = $rate == 0.0 ? '4' : ($rate == 16.0 ? '2' : '1');

            $itemNode = $dom->createElement('Item');
            $itemNode->appendChild($dom->createElement('NumeroLinea', (string)($idx + 1)));
            $itemNode->appendChild($dom->createElement('IndicadorFacturacion', $indFact));
            $itemNode->appendChild($dom->createElement('NombreItem', htmlspecialchars($item['product_name'] ?? 'Producto', ENT_XML1, 'UTF-8')));
            $itemNode->appendChild($dom->createElement('IndicadorBienoServicio', ($item['product_type'] ?? 'standard') === 'service' ? '2' : '1'));
            $itemNode->appendChild($dom->createElement('CantidadItem', number_format((float)$item['quantity'], 2, '.', '')));
            $itemNode->appendChild($dom->createElement('PrecioUnitarioItem', number_format((float)$item['unit_price'], 2, '.', '')));
            if ($tipAmount > 0) {
                $tablaImp = $dom->createElement('TablaImpuestoAdicional');
                $tablaImp->appendChild($dom->createElement('TipoImpuesto', '001'));
                $itemNode->appendChild($tablaImp);
            }
            $itemNode->appendChild($dom->createElement('MontoItem', number_format((float)$item['subtotal'], 2, '.', '')));
            $detalles->appendChild($itemNode);
        }

        // 6. InformacionReferencia (obligatorio en Nota de Crédito 34 y Nota de Débito 33)
        if (!empty($sale['reference_ncf'])) {
            $ref = $dom->createElement('InformacionReferencia');
            $ref->appendChild($dom->createElement('NCFModificado', $sale['reference_ncf']));
            $refDate = !empty($sale['reference_date']) ? date('d-m-Y', strtotime($sale['reference_date'])) : date('d-m-Y');
            $ref->appendChild($dom->createElement('FechaNCFModificado', $refDate));
            $ref->appendChild($dom->createElement('CodigoModificacion', $sale['modification_code'] ?? '1')); // 1 = Anula NCF modificado
            $root->appendChild($ref);
        }

        $root->appendChild($dom->createElement('FechaHoraFirma', date('d-m-Y H:i:s')));

        return $dom->saveXML();
    }

    /**
     * Verifica si el certificado digital (.pfx/.p12) está configurado y es legible por OpenSSL
     */
    public static function checkCertificate(?string $certPath, ?string $certPassword): array {
        if (empty($certPath) || !file_exists($certPath)) {
            return ['ready' => false, 'reason' => 'Certificado .pfx/.p12 no configurado (modo simulación de pruebas)'];
        }
        $pkcs12 = file_get_contents($certPath);
        $certs = [];
        if (!function_exists('openssl_pkcs12_read') || !openssl_pkcs12_read($pkcs12, $certs, (string)$certPassword)) {
            return ['ready' => false, 'reason' => 'No se pudo leer el certificado .pfx (verifique contraseña o extensión OpenSSL)'];
        }
        if (empty($certs['cert']) || empty($certs['pkey'])) {
            return ['ready' => false, 'reason' => 'El archivo .pfx no contiene certificado y llave privada válidos'];
        }
        return ['ready' => true, 'certs' => $certs];
    }

    /**
     * Firma un documento XML con XMLDSig Enveloped (SHA-256 + RSA-SHA256)
     * Devuelve el XML firmado y los 6 caracteres de CodigoSeguridad para el QR.
     */
    public static function signXml(string $xml, array $certs): array {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;
        if (!$dom->loadXML($xml)) {
            throw new Exception("XML inválido al intentar firmar");
        }

        $root = $dom->documentElement;
        $c14n = $root->C14N(false, false);
        $digestValue = base64_encode(hash('sha256', $c14n, true));

        $nsDsig = 'http://www.w3.org/2000/09/xmldsig#';
        $sig = $dom->createElementNS($nsDsig, 'Signature');
        $signedInfo = $dom->createElementNS($nsDsig, 'SignedInfo');

        $canonMethod = $dom->createElementNS($nsDsig, 'CanonicalizationMethod');
        $canonMethod->setAttribute('Algorithm', 'http://www.w3.org/TR/2001/REC-xml-c14n-20010315');
        $signedInfo->appendChild($canonMethod);

        $sigMethod = $dom->createElementNS($nsDsig, 'SignatureMethod');
        $sigMethod->setAttribute('Algorithm', 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256');
        $signedInfo->appendChild($sigMethod);

        $reference = $dom->createElementNS($nsDsig, 'Reference');
        $reference->setAttribute('URI', '');

        $transforms = $dom->createElementNS($nsDsig, 'Transforms');
        $transform = $dom->createElementNS($nsDsig, 'Transform');
        $transform->setAttribute('Algorithm', 'http://www.w3.org/2000/09/xmldsig#enveloped-signature');
        $transforms->appendChild($transform);
        $reference->appendChild($transforms);

        $digestMethod = $dom->createElementNS($nsDsig, 'DigestMethod');
        $digestMethod->setAttribute('Algorithm', 'http://www.w3.org/2001/04/xmlenc#sha256');
        $reference->appendChild($digestMethod);

        $reference->appendChild($dom->createElementNS($nsDsig, 'DigestValue', $digestValue));
        $signedInfo->appendChild($reference);
        $sig->appendChild($signedInfo);

        $root->appendChild($sig);

        $signedInfoC14n = $signedInfo->C14N(false, false);
        $rawSignature = '';
        if (!openssl_sign($signedInfoC14n, $rawSignature, $certs['pkey'], OPENSSL_ALGO_SHA256)) {
            throw new Exception("Error firmando el documento XML con la llave privada");
        }
        $sigValueB64 = base64_encode($rawSignature);
        $sig->appendChild($dom->createElementNS($nsDsig, 'SignatureValue', $sigValueB64));

        // Limpiar encabezados PEM para X509Certificate
        $certClean = preg_replace('/-----BEGIN CERTIFICATE-----|-----END CERTIFICATE-----|\s+/', '', $certs['cert']);
        $keyInfo = $dom->createElementNS($nsDsig, 'KeyInfo');
        $x509Data = $dom->createElementNS($nsDsig, 'X509Data');
        $x509Data->appendChild($dom->createElementNS($nsDsig, 'X509Certificate', $certClean));
        $keyInfo->appendChild($x509Data);
        $sig->appendChild($keyInfo);

        return [
            'xml'           => $dom->saveXML(),
            'security_code' => substr($sigValueB64, 0, 6),
        ];
    }

    /**
     * Cliente HTTP cURL genérico para endpoints REST de la DGII
     */
    private static function httpRequest(string $method, string $url, array $headers = [], $postFields = null): array {
        if (!function_exists('curl_init')) {
            throw new Exception("La extensión cURL de PHP no está habilitada en el servidor");
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        if ($postFields !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        }
        $body = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            throw new Exception("Error de conexión con DGII: {$curlErr}");
        }
        return ['code' => $httpCode, 'body' => $body];
    }

    /**
     * Autenticación DGII: obtiene Semilla, la firma con el .pfx y la canjea por un Bearer Token
     */
    public static function authenticateWithSeed(string $environment, array $certs): string {
        $endpoints = self::getEndpoints($environment);

        $seedRes = self::httpRequest('GET', $endpoints['semilla'], ['Accept: application/xml']);
        if ($seedRes['code'] < 200 || $seedRes['code'] >= 300 || empty($seedRes['body'])) {
            throw new Exception("No se pudo obtener la semilla DGII (HTTP {$seedRes['code']})");
        }

        $signedSeed = self::signXml($seedRes['body'], $certs);

        $tmpFile = tempnam(sys_get_temp_dir(), 'dgii_seed_');
        file_put_contents($tmpFile, $signedSeed['xml']);
        $postFields = ['xml' => new CURLFile($tmpFile, 'text/xml', 'semilla.xml')];

        try {
            $tokenRes = self::httpRequest('POST', $endpoints['validar_semilla'], ['Accept: application/json'], $postFields);
        } finally {
            if (file_exists($tmpFile)) unlink($tmpFile);
        }

        $decoded = json_decode($tokenRes['body'], true);
        if ($tokenRes['code'] < 200 || $tokenRes['code'] >= 300 || empty($decoded['token'])) {
            throw new Exception("Validación de semilla DGII fallida (HTTP {$tokenRes['code']}): " . ($tokenRes['body'] ?: 'Sin respuesta'));
        }
        return $decoded['token'];
    }

    /**
     * Envía un XML e-CF firmado al endpoint de Recepción de la DGII y retorna la respuesta + TrackId
     */
    public static function sendSignedEcf(string $environment, string $token, string $signedXml, string $fileName = 'ecf.xml'): array {
        $endpoints = self::getEndpoints($environment);
        $tmpFile = tempnam(sys_get_temp_dir(), 'dgii_ecf_');
        file_put_contents($tmpFile, $signedXml);
        $postFields = ['xml' => new CURLFile($tmpFile, 'text/xml', $fileName)];

        try {
            $res = self::httpRequest(
                'POST',
                $endpoints['recepcion_ecf'],
                ["Authorization: Bearer {$token}", 'Accept: application/json'],
                $postFields
            );
        } finally {
            if (file_exists($tmpFile)) unlink($tmpFile);
        }

        $json = json_decode($res['body'], true) ?: ['raw' => $res['body']];
        if ($res['code'] < 200 || $res['code'] >= 300) {
            throw new Exception("Error enviando e-CF a DGII (HTTP {$res['code']}): " . ($res['body'] ?: 'Sin respuesta'));
        }
        return $json;
    }

    /**
     * Construye el XML <RFCE> (Resumen Factura de Consumo < RD$250,000) a partir del <ECF> firmado
     */
    public static function buildRfceXml(string $fullEcfXml, string $securityCode): string {
        $src = new DOMDocument('1.0', 'UTF-8');
        if (!$src->loadXML($fullEcfXml)) {
            throw new Exception("XML e-CF inválido al generar RFCE");
        }
        $xpath = new DOMXPath($src);
        $getVal = function(string $path) use ($xpath): string {
            $nodes = $xpath->query($path);
            return ($nodes && $nodes->length > 0) ? trim($nodes->item(0)->nodeValue) : '';
        };

        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;

        $root = $dom->createElement('RFCE');
        $dom->appendChild($root);

        $enc = $dom->createElement('Encabezado');
        $root->appendChild($enc);
        $enc->appendChild($dom->createElement('Version', '1.0'));

        $idDoc = $dom->createElement('IdDoc');
        $idDoc->appendChild($dom->createElement('TipoeCF', '32'));
        $idDoc->appendChild($dom->createElement('eNCF', $getVal('//IdDoc/eNCF')));
        $idDoc->appendChild($dom->createElement('TipoIngresos', $getVal('//IdDoc/TipoIngresos') ?: '01'));
        $idDoc->appendChild($dom->createElement('TipoPago', $getVal('//IdDoc/TipoPago') ?: '1'));
        $enc->appendChild($idDoc);

        $emisor = $dom->createElement('Emisor');
        $emisor->appendChild($dom->createElement('RNCEmisor', $getVal('//Emisor/RNCEmisor')));
        $emisor->appendChild($dom->createElement('RazonSocialEmisor', htmlspecialchars($getVal('//Emisor/RazonSocialEmisor'), ENT_XML1, 'UTF-8')));
        $emisor->appendChild($dom->createElement('FechaEmision', $getVal('//Emisor/FechaEmision') ?: date('d-m-Y')));
        $enc->appendChild($emisor);

        $comprador = $dom->createElement('Comprador');
        $rncComp = $getVal('//Comprador/RNCComprador');
        if ($rncComp !== '') {
            $comprador->appendChild($dom->createElement('RNCComprador', $rncComp));
        }
        $comprador->appendChild($dom->createElement('RazonSocialComprador', htmlspecialchars($getVal('//Comprador/RazonSocialComprador') ?: 'Consumidor Final', ENT_XML1, 'UTF-8')));
        $enc->appendChild($comprador);

        $totales = $dom->createElement('Totales');
        foreach (['MontoGravadoTotal', 'MontoGravadoI1', 'MontoGravadoI2', 'MontoExento', 'TotalITBIS', 'TotalITBIS1', 'TotalITBIS2', 'MontoImpuestoAdicional', 'MontoTotal'] as $tag) {
            $v = $getVal("//Totales/{$tag}");
            if ($v !== '') {
                $totales->appendChild($dom->createElement($tag, $v));
            }
        }
        $enc->appendChild($totales);

        $enc->appendChild($dom->createElement('CodigoSeguridadeCF', $securityCode));

        return $dom->saveXML();
    }

    /**
     * Envía un <RFCE> firmado al endpoint de Resumen de Consumo DGII (< RD$250,000)
     */
    public static function sendSignedRfce(string $environment, string $token, string $signedRfceXml, string $fileName = 'rfce.xml'): array {
        $endpoints = self::getEndpoints($environment);
        $tmpFile = tempnam(sys_get_temp_dir(), 'dgii_rfce_');
        file_put_contents($tmpFile, $signedRfceXml);
        $postFields = ['xml' => new CURLFile($tmpFile, 'text/xml', $fileName)];

        try {
            $res = self::httpRequest(
                'POST',
                $endpoints['recepcion_rfce'],
                ["Authorization: Bearer {$token}", 'Accept: application/json'],
                $postFields
            );
        } finally {
            if (file_exists($tmpFile)) unlink($tmpFile);
        }

        $json = json_decode($res['body'], true) ?: ['raw' => $res['body']];
        if ($res['code'] < 200 || $res['code'] >= 300) {
            throw new Exception("Error enviando RFCE a DGII (HTTP {$res['code']}): " . ($res['body'] ?: 'Sin respuesta'));
        }
        return $json;
    }

    /**
     * Consulta el estado de un envío por TrackId en la DGII
     */
    public static function queryTrackId(string $environment, string $token, string $trackId): array {
        $endpoints = self::getEndpoints($environment);
        $url = $endpoints['consulta_trackid'] . '?TrackId=' . urlencode($trackId);
        $res = self::httpRequest('GET', $url, ["Authorization: Bearer {$token}", 'Accept: application/json']);
        $json = json_decode($res['body'], true) ?: ['raw' => $res['body']];
        if ($res['code'] < 200 || $res['code'] >= 300) {
            throw new Exception("Error consultando TrackId (HTTP {$res['code']}): " . ($res['body'] ?: 'Sin respuesta'));
        }
        return $json;
    }

    /**
     * Construye el XML de Acuse de Recibo (<ARECF>) para un comprobante recibido
     */
    public static function buildArecfXml(array $business, string $senderRnc, string $encf, string $estado = '0', ?string $codigoMotivo = null): string {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;

        $root = $dom->createElement('ARECF');
        $dom->appendChild($root);

        $det = $dom->createElement('DetalleAcusedeRecibo');
        $root->appendChild($det);
        $det->appendChild($dom->createElement('Version', '1.0'));
        $det->appendChild($dom->createElement('RNCEmisor', preg_replace('/\D/', '', $senderRnc)));
        $det->appendChild($dom->createElement('RNCComprador', preg_replace('/\D/', '', $business['rnc'] ?? '130999991')));
        $det->appendChild($dom->createElement('eNCF', $encf));
        $det->appendChild($dom->createElement('Estado', $estado)); // 0 = e-CF Recibido, 1 = e-CF No Recibido
        if ($codigoMotivo !== null && $estado !== '0') {
            $det->appendChild($dom->createElement('CodigoMotivoNoRecibido', $codigoMotivo));
        }
        $det->appendChild($dom->createElement('FechaHoraAcuseRecibo', date('d-m-Y H:i:s')));

        return $dom->saveXML();
    }

    /**
     * Construye el XML de Aprobación Comercial (<ACECF>) para un comprobante recibido
     */
    public static function buildAcecfXml(array $business, string $senderRnc, string $encf, string $issueDate, float $totalAmount, string $estado = '1', ?string $motivo = null): string {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;

        $root = $dom->createElement('ACECF');
        $dom->appendChild($root);

        $det = $dom->createElement('DetalleAprobacionComercial');
        $root->appendChild($det);
        $det->appendChild($dom->createElement('Version', '1.0'));
        $det->appendChild($dom->createElement('RNCEmisor', preg_replace('/\D/', '', $senderRnc)));
        $det->appendChild($dom->createElement('eNCF', $encf));
        $det->appendChild($dom->createElement('FechaEmision', $issueDate ?: date('d-m-Y')));
        $det->appendChild($dom->createElement('MontoTotal', number_format($totalAmount, 2, '.', '')));
        $det->appendChild($dom->createElement('RNCComprador', preg_replace('/\D/', '', $business['rnc'] ?? '130999991')));
        $det->appendChild($dom->createElement('Estado', $estado)); // 1 = Aprobado, 2 = Rechazado
        if ($motivo !== null && $estado === '2') {
            $det->appendChild($dom->createElement('DetalleMotivoRechazo', htmlspecialchars($motivo, ENT_XML1, 'UTF-8')));
        }
        $det->appendChild($dom->createElement('FechaHoraAprobacionComercial', date('d-m-Y H:i:s')));

        return $dom->saveXML();
    }

    /**
     * Envía una Aprobación Comercial (<ACECF>) firmada a la DGII (o simula si no hay .pfx)
     */
    public static function sendCommercialApproval(array $business, string $acecfXml): array {
        $certStatus = self::checkCertificate($business['dgii_certificate_path'] ?? null, $business['dgii_certificate_password'] ?? null);
        if (!$certStatus['ready']) {
            return ['mode' => 'simulation', 'xml' => $acecfXml, 'response' => ['estado' => 'Simulado sin .pfx']];
        }

        $environment = ($business['dgii_environment'] ?? 'test') === 'production' ? 'production' : 'test';
        $signed = self::signXml($acecfXml, $certStatus['certs']);
        $token = self::authenticateWithSeed($environment, $certStatus['certs']);
        $endpoints = self::getEndpoints($environment);

        $tmpFile = tempnam(sys_get_temp_dir(), 'dgii_acecf_');
        file_put_contents($tmpFile, $signed['xml']);
        $postFields = ['xml' => new CURLFile($tmpFile, 'text/xml', 'acecf.xml')];
        try {
            $res = self::httpRequest('POST', $endpoints['aprobacion_comercial'], ["Authorization: Bearer {$token}", 'Accept: application/json'], $postFields);
        } finally {
            if (file_exists($tmpFile)) unlink($tmpFile);
        }

        $json = json_decode($res['body'], true) ?: ['raw' => $res['body']];
        if ($res['code'] < 200 || $res['code'] >= 300) {
            throw new Exception("Error enviando Aprobación Comercial a DGII (HTTP {$res['code']}): " . ($res['body'] ?: 'Sin respuesta'));
        }
        return ['mode' => 'dgii', 'xml' => $signed['xml'], 'response' => $json];
    }

    /**
     * Procesa la cola offline de comprobantes e-CF pendientes de envío a la DGII.
     * - Sin .pfx: opera en modo simulación seguro sin tocar servidores externos.
     * - Con .pfx: firma XMLDSig, autentica por semilla y envía al ambiente configurado (e-CF o RFCE).
     */
    public static function processQueue(PDO $pdo, int $businessId): array {
        $stmtBiz = $pdo->prepare("SELECT rnc, dgii_environment, dgii_certificate_path, dgii_certificate_password FROM businesses WHERE id = ?");
        $stmtBiz->execute([$businessId]);
        $biz = $stmtBiz->fetch() ?: [];

        $environment = ($biz['dgii_environment'] ?? 'test') === 'production' ? 'production' : 'test';
        $certStatus = self::checkCertificate($biz['dgii_certificate_path'] ?? null, $biz['dgii_certificate_password'] ?? null);

        $stmt = $pdo->prepare("
            SELECT q.*, s.ecf_ncf, s.ecf_type, s.total
            FROM dgii_ecf_queue q
            LEFT JOIN sales s ON q.sale_id = s.id
            WHERE q.business_id = ? AND q.status IN ('pending', 'failed')
            ORDER BY q.id ASC LIMIT 10
        ");
        $stmt->execute([$businessId]);
        $queueItems = $stmt->fetchAll();

        $processed = 0;
        $errors = 0;
        $token = null;

        if ($certStatus['ready'] && !empty($queueItems)) {
            $token = self::authenticateWithSeed($environment, $certStatus['certs']);
        }

        foreach ($queueItems as $item) {
            try {
                if (!$certStatus['ready']) {
                    // Modo simulación seguro previo a certificación
                    $trackId = 'SIM-' . strtoupper(bin2hex(random_bytes(6)));
                    $stmtUpdQueue = $pdo->prepare("UPDATE dgii_ecf_queue SET status = 'sent', track_id = ?, attempts = attempts + 1, last_error = NULL WHERE id = ?");
                    $stmtUpdQueue->execute([$trackId, $item['id']]);

                    $stmtUpdSale = $pdo->prepare("UPDATE sales SET ecf_status = 'approved' WHERE id = ?");
                    $stmtUpdSale->execute([$item['sale_id']]);
                    $processed++;
                    continue;
                }

                // Modo real con certificado .pfx: firmar (si aún no está firmado) y enviar
                $xmlToSend = $item['payload_xml'];
                $secCode = '000000';
                if (strpos($xmlToSend, '<Signature') === false) {
                    $signed = self::signXml($xmlToSend, $certStatus['certs']);
                    $xmlToSend = $signed['xml'];
                    $secCode = $signed['security_code'];
                } else {
                    if (preg_match('/<SignatureValue>([^<]+)<\/SignatureValue>/', $xmlToSend, $m)) {
                        $secCode = substr($m[1], 0, 6);
                    }
                }

                $isRfce = (($item['ecf_type'] ?? '') === '32' && (float)($item['total'] ?? 0) < 250000);
                if ($isRfce) {
                    $rfceXml = self::buildRfceXml($xmlToSend, $secCode);
                    $signedRfce = self::signXml($rfceXml, $certStatus['certs']);
                    $fileName = ($biz['rnc'] ?? '130999991') . ($item['ecf_ncf'] ?? ('RFCE' . $item['sale_id'])) . '.xml';
                    $resp = self::sendSignedRfce($environment, $token, $signedRfce['xml'], $fileName);
                } else {
                    $fileName = ($biz['rnc'] ?? '130999991') . ($item['ecf_ncf'] ?? ('SALE' . $item['sale_id'])) . '.xml';
                    $resp = self::sendSignedEcf($environment, $token, $xmlToSend, $fileName);
                }
                $trackId = $resp['trackId'] ?? ($resp['TrackId'] ?? null);

                $stmtUpdQueue = $pdo->prepare("
                    UPDATE dgii_ecf_queue
                    SET status = 'sent', payload_xml = ?, track_id = ?, response_json = ?, attempts = attempts + 1, last_error = NULL
                    WHERE id = ?
                ");
                $stmtUpdQueue->execute([$xmlToSend, $trackId, json_encode($resp), $item['id']]);

                $stmtUpdSale = $pdo->prepare("UPDATE sales SET ecf_status = 'approved' WHERE id = ?");
                $stmtUpdSale->execute([$item['sale_id']]);
                $processed++;
            } catch (Exception $e) {
                $stmtErr = $pdo->prepare("UPDATE dgii_ecf_queue SET attempts = attempts + 1, last_error = ?, status = 'failed' WHERE id = ?");
                $stmtErr->execute([$e->getMessage(), $item['id']]);
                $errors++;
            }
        }

        return [
            'processed'        => $processed,
            'errors'           => $errors,
            'certificate_mode' => $certStatus['ready'] ? 'pfx_ready' : 'simulation',
            'environment'      => $environment,
        ];
    }
}

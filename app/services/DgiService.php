<?php
/**
 * Servicio de Integración DGI (Facturación Electrónica Simulada / Real)
 */

class DgiService {

    /**
     * Genera el CUFE (Código Único de Factura Electrónica) y datos DGI para una venta
     */
    public static function authorizeInvoice(array $saleData, array $items, array $customer) {
        // Simulación robusta de generación de CUFE (Estandarizado DGI)
        $rucEmisor = "155555555-2-2023"; // RUC de ejemplo del emisor
        $tipoDocumento = "01"; // 01: Factura de Operación
        $puntoFacturacion = "001";
        $numeroFactura = str_pad($saleData['sale_id'], 10, "0", STR_PAD_LEFT);
        $fecha = date('Ymd');
        $serialUnico = strtoupper(bin2hex(random_bytes(6)));

        // Estructura CUFE: RucEmisor + TipoDoc + PtoFac + NroFactura + Fecha + Serial
        $cufe = "FE{$rucEmisor}{$tipoDocumento}{$puntoFacturacion}{$numeroFactura}{$fecha}{$serialUnico}";

        // URL del código QR para verificación DGI (Ej: portal de consulta DGI)
        $qrUrl = "https://dgi.mef.gob.pa/consultaFE/fe.xhtml?cufe={$cufe}&total=" . number_format($saleData['total'], 2, '.', '');

        // Generación de XML simulado firmado digitalmente
        $xmlPayload = self::generateSignedXml($cufe, $saleData, $items, $customer);

        return [
            'status' => 'dgi_authorized',
            'cufe' => $cufe,
            'qr_url' => $qrUrl,
            'xml_response' => $xmlPayload,
            'message' => 'Factura autorizada exitosamente por la DGI (Ambiente de Pruebas)'
        ];
    }

    private static function generateSignedXml($cufe, $saleData, $items, $customer) {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $root = $dom->createElement('rFe');
        $root->setAttribute('xmlns', 'http://dgi.mef.gob.pa/fe');
        $root->setAttribute('CUFE', $cufe);

        // Datos Generales
        $info = $dom->createElement('gInfo');
        $info->appendChild($dom->createElement('dFecEmision', date('c')));
        $info->appendChild($dom->createElement('iTipoEmision', '01')); // 01: Normal
        $root->appendChild($info);

        // Receptor (Cliente)
        $receptor = $dom->createElement('gReceptor');
        $receptor->appendChild($dom->createElement('rRuc', $customer['ruc_cedula'] ?? '0-000-000'));
        $receptor->appendChild($dom->createElement('rNombre', htmlspecialchars($customer['business_name'] ?? 'Consumidor Final')));
        $root->appendChild($receptor);

        // Totales
        $totales = $dom->createElement('gTotales');
        $totales->appendChild($dom->createElement('dSubTotal', number_format($saleData['subtotal'], 2, '.', '')));
        $totales->appendChild($dom->createElement('dItbms', number_format($saleData['tax_total'], 2, '.', '')));
        $totales->appendChild($dom->createElement('dTotalNeto', number_format($saleData['total'], 2, '.', '')));
        $root->appendChild($totales);

        $dom->appendChild($root);
        return $dom->saveXML();
    }
}

<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Shared, TCPDF-safe presentation components for purchase documents.
 *
 * This deliberately contains presentation only: document values continue to
 * be supplied by the existing purchase workflow.
 */
class Pdf_document_design
{
    public static function styles()
    {
        return <<<'HTML'
<style>
    .bakos-pdf { color:#24211f; font-size:9.5pt; line-height:1.35; }
    .bakos-pdf table { border-collapse:collapse; width:100%; }
    .bakos-header { border-bottom:2px solid #6b3f2d; padding-bottom:8px; margin-bottom:14px; }
    .bakos-company-name { color:#3f2519; font-size:19pt; font-weight:bold; letter-spacing:0.6px; }
    .bakos-company-label { color:#9a6a3a; font-size:7.5pt; font-weight:bold; letter-spacing:0.7px; }
    .bakos-company-info { color:#625b56; font-size:8pt; text-align:right; }
    .bakos-title { background-color:#f4eee8; border:1px solid #d8c6b8; color:#3f2519; font-size:16pt; font-weight:bold; letter-spacing:0.4px; padding:10px; text-align:center; }
    .bakos-date { color:#625b56; font-size:8.5pt; padding-top:5px; text-align:center; }
    .bakos-section { border:1px solid #ded8d2; margin-top:12px; }
    .bakos-section-heading { background-color:#f7f5f3; border-bottom:1px solid #ded8d2; color:#6b3f2d; font-size:8pt; font-weight:bold; letter-spacing:0.5px; padding:6px 8px; }
    .bakos-label { color:#756c66; font-size:7.5pt; font-weight:bold; padding:7px 8px; text-transform:uppercase; width:27%; }
    .bakos-value { color:#24211f; font-size:9.5pt; padding:7px 8px; }
    .bakos-data { border:1px solid #cfc7c0; margin-top:14px; }
    .bakos-data th { background-color:#4c3024; color:#ffffff; font-size:8pt; font-weight:bold; padding:8px 6px; }
    .bakos-data td { border-top:1px solid #ded8d2; padding:8px 6px; vertical-align:middle; }
    .bakos-data .numeric { text-align:right; white-space:nowrap; }
    .bakos-total { margin-top:10px; }
    .bakos-total td { padding:5px 7px; }
    .bakos-total-label { color:#625b56; font-weight:bold; text-align:right; }
    .bakos-total-value { border-bottom:1px solid #cfc7c0; text-align:right; width:24%; }
    .bakos-total-final td { background-color:#f4eee8; border-top:1px solid #bda18c; color:#3f2519; font-size:10pt; font-weight:bold; }
    .bakos-note { background-color:#f7f5f3; border-left:3px solid #9a6a3a; color:#4f4843; margin-top:12px; padding:8px 10px; }
    .bakos-signatures { margin-top:28px; page-break-inside:avoid; }
    .bakos-signature { border-top:1px solid #9a918a; min-height:64px; padding:7px 8px 0; text-align:center; }
    .bakos-signature-title { color:#6b3f2d; font-size:8pt; font-weight:bold; letter-spacing:0.4px; text-transform:uppercase; }
    .bakos-approval-image { height:52px; max-width:80px; }
    .bakos-footer { border-top:1px solid #d8c6b8; color:#756c66; font-size:7.5pt; margin-top:20px; padding-top:7px; text-align:center; }
</style>
HTML;
    }

    public static function header($companyName, $address)
    {
        return '<table class="bakos-header" cellpadding="0"><tr>'
            . '<td width="58%"><div class="bakos-company-label">DOCUMENT ADMINISTRATIF</div><div class="bakos-company-name">' . $companyName . '</div></td>'
            . '<td width="42%">' . self::companyInfo($address) . '</td>'
            . '</tr></table>';
    }

    public static function companyInfo($address)
    {
        return '<div class="bakos-company-info">' . _l('address') . ' : ' . $address . '</div>';
    }

    public static function documentTitle($title, $date)
    {
        return '<div class="bakos-title">' . $title . '</div><div class="bakos-date">' . $date . '</div>';
    }

    public static function informationSection($rows, $heading = null)
    {
        $html = '<table class="bakos-section" cellpadding="0">';
        if ($heading !== null) {
            $html .= '<tr><td colspan="2" class="bakos-section-heading">' . $heading . '</td></tr>';
        }
        foreach ($rows as $row) {
            $html .= '<tr><td class="bakos-label">' . $row[0] . '</td><td class="bakos-value">' . $row[1] . '</td></tr>';
        }
        return $html . '</table>';
    }

    public static function dataTable($headers, $rows, $numericColumns = [])
    {
        $html = '<table class="bakos-data" cellpadding="0"><thead><tr>';
        foreach ($headers as $index => $header) {
            $html .= '<th' . (in_array($index, $numericColumns) ? ' class="numeric"' : '') . '>' . $header . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr nobr="true">';
            foreach ($row as $index => $value) {
                $html .= '<td' . (in_array($index, $numericColumns) ? ' class="numeric"' : '') . '>' . $value . '</td>';
            }
            $html .= '</tr>';
        }
        return $html . '</tbody></table>';
    }

    public static function checkboxGroup($items)
    {
        $html = '<table cellpadding="0"><tr>';
        foreach ($items as $item) {
            $html .= '<td style="padding:4px 12px 4px 0;"><span style="border:1px solid #756c66; color:#ffffff; font-size:8pt;">&nbsp;&nbsp;</span> ' . $item . '</td>';
        }
        return $html . '</tr></table>';
    }

    public static function signatureSection($blocks)
    {
        $html = '<table class="bakos-signatures" cellpadding="0"><tr>';
        foreach ($blocks as $block) {
            $width = isset($block['width']) ? ' width="' . $block['width'] . '"' : '';
            $html .= '<td' . $width . ' class="bakos-signature"><div class="bakos-signature-title">'
                . $block['title'] . '</div>' . (isset($block['content']) ? $block['content'] : '') . '</td>';
        }
        return $html . '</tr></table>';
    }

    public static function footer($companyName, $address)
    {
        return '<div class="bakos-footer">' . $companyName . ' &nbsp;•&nbsp; ' . $address . '</div>';
    }
}

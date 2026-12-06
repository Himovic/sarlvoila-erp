<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
 * SARL VOILA - En-tête moderne commun des bordereaux PDF de l'inventaire
 * (bons de livraison, bons de réception, bons d'exportation / réception production)
 * HTML compatible TCPDF : tableaux, bgcolor, bordures simples.
 */

define('WH_PDF_PRIMARY', '#E02525');
define('WH_PDF_ACCENT', '#FEC61E');
define('WH_PDF_DARK', '#1F2937');
define('WH_PDF_MUTED', '#6B7280');
define('WH_PDF_SOFT', '#F6F6F7');

/**
 * En-tête du document
 *
 * @param array $args
 *   - title        : titre du document (ex. BON DE LIVRAISON)
 *   - number       : numéro du document
 *   - meta         : [libellé => valeur] affichés sous le numéro (date, dépôt, statut...)
 *   - party_label  : titre de la carte de gauche (ex. Client, Fournisseur, Destination)
 *   - party_html   : contenu HTML de la carte de gauche
 *   - extra_label  : titre de la carte de droite (optionnel)
 *   - extra_html   : contenu HTML de la carte de droite (optionnel)
 *   - color        : couleur du bandeau (défaut : rouge de la charte)
 */
function wh_voila_pdf_header($args)
{
    $title  = isset($args['title']) ? $args['title'] : '';
    $number = isset($args['number']) ? $args['number'] : '';
    $meta   = isset($args['meta']) ? $args['meta'] : [];
    $color  = isset($args['color']) ? $args['color'] : WH_PDF_PRIMARY;

    $company_name = get_option('invoice_company_name');
    $organization = format_organization_info();
    // le nom de la société est affiché séparément, en plus grand
    $organization = preg_replace('/<b[^>]*>\s*' . preg_quote(html_escape($company_name), '/') . '\s*<\/b>(<br\s*\/?>)?/i', '', $organization, 1);

    $meta_rows = '';
    foreach ($meta as $label => $value) {
        if ($value === '' || $value === null) {
            continue;
        }
        $meta_rows .= '<tr>'
            . '<td style="width:42%;font-size:8pt;color:' . WH_PDF_MUTED . ';">' . $label . '</td>'
            . '<td align="right" style="width:58%;font-size:9pt;color:' . WH_PDF_DARK . ';font-weight:bold;">' . $value . '</td>'
            . '</tr>';
    }

    $html = '<table width="100%" cellpadding="0" cellspacing="0" border="0"><tr>';

    // société
    $html .= '<td style="width:54%;">'
        . '<div>' . wh_voila_pdf_logo() . '</div>'
        . '<span style="font-size:12pt;font-weight:bold;color:' . WH_PDF_DARK . ';">' . html_escape($company_name) . '</span><br />'
        . '<span style="font-size:7.5pt;color:' . WH_PDF_MUTED . ';line-height:1.35;">' . $organization . '</span>'
        . '</td>';

    // bandeau titre + numéro
    $html .= '<td style="width:46%;">'
        . '<table width="100%" cellpadding="7" cellspacing="0" border="0">'
        . '<tr><td bgcolor="' . $color . '" align="right" style="color:#FFFFFF;">'
        . '<span style="font-size:15pt;font-weight:bold;letter-spacing:1px;">' . mb_strtoupper($title, 'UTF-8') . '</span><br />'
        . '<span style="font-size:10.5pt;">N° ' . html_escape($number) . '</span>'
        . '</td></tr>'
        . '<tr><td bgcolor="' . WH_PDF_SOFT . '">'
        . '<table width="100%" cellpadding="2" cellspacing="0" border="0">' . $meta_rows . '</table>'
        . '</td></tr>'
        . '</table>'
        . '</td>';

    $html .= '</tr></table>';

    // liseré d'accent
    $html .= '<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:6px;">'
        . '<tr><td height="3" bgcolor="' . $color . '" style="width:18%;"></td><td height="3" bgcolor="' . WH_PDF_ACCENT . '" style="width:82%;"></td></tr>'
        . '</table><br /><br />';

    // cartes d'information
    if (!empty($args['party_html']) || !empty($args['extra_html'])) {
        $html .= '<table width="100%" cellpadding="8" cellspacing="0" border="0"><tr>';
        $html .= '<td bgcolor="' . WH_PDF_SOFT . '" style="width:49%;border-left:3px solid ' . $color . ';">'
            . wh_voila_pdf_card_title(isset($args['party_label']) ? $args['party_label'] : '')
            . '<span style="font-size:9pt;color:' . WH_PDF_DARK . ';">' . (isset($args['party_html']) ? $args['party_html'] : '') . '</span>'
            . '</td>';
        $html .= '<td style="width:2%;"></td>';
        if (!empty($args['extra_html'])) {
            $html .= '<td bgcolor="' . WH_PDF_SOFT . '" style="width:49%;border-left:3px solid ' . WH_PDF_ACCENT . ';">'
                . wh_voila_pdf_card_title(isset($args['extra_label']) ? $args['extra_label'] : '')
                . '<span style="font-size:9pt;color:' . WH_PDF_DARK . ';">' . $args['extra_html'] . '</span>'
                . '</td>';
        } else {
            $html .= '<td style="width:49%;"></td>';
        }
        $html .= '</tr></table><br /><br />';
    }

    return $html;
}

/**
 * Logo de la société à hauteur fixe (la feuille de style des anciens bordereaux réduit
 * toutes les images à 34px : le style en ligne a priorité).
 */
function wh_voila_pdf_logo($height = 100)
{
    $logo = preg_replace('/\swidth="[^"]*"/i', '', pdf_logo_url(), 1);

    return preg_replace('/<img\b/i', '<img height="' . (int) $height . '" style="height:' . (int) $height . 'px;"', $logo, 1);
}

function wh_voila_pdf_card_title($label)
{
    if ($label == '') {
        return '';
    }

    return '<span style="font-size:7.5pt;color:' . WH_PDF_MUTED . ';font-weight:bold;letter-spacing:1px;">' . mb_strtoupper($label, 'UTF-8') . '</span><br />';
}

/**
 * Style de l'en-tête des tableaux d'articles
 */
function wh_voila_pdf_th_style($align = 'left')
{
    return 'background-color:' . WH_PDF_DARK . ';color:#FFFFFF;font-weight:bold;font-size:8.5pt;text-align:' . $align . ';';
}

/**
 * Bloc des signatures
 * @param array $labels
 */
function wh_voila_pdf_signatures($labels)
{
    $width = floor(100 / max(1, count($labels)));
    $html  = '<br /><br /><table width="100%" cellpadding="6" cellspacing="0" border="0"><tr>';
    foreach ($labels as $label) {
        $html .= '<td align="center" style="width:' . $width . '%;font-size:9pt;color:' . WH_PDF_DARK . ';font-weight:bold;">' . $label . '</td>';
    }
    $html .= '</tr><tr>';
    foreach ($labels as $label) {
        $html .= '<td align="center" height="55" style="width:' . $width . '%;font-size:7.5pt;color:' . WH_PDF_MUTED . ';border-bottom:1px solid #D1D5DB;">' . _l('sign_full_name') . '</td>';
    }
    $html .= '</tr></table>';

    return $html;
}

/**
 * Libellé du statut workflow pour les PDF
 */
function wh_voila_pdf_status_label($document)
{
    $status = wh_delivery_wf_status($document);
    $labels = [
        'draft'     => _l('wh_wf_status_draft'),
        'confirmed' => _l('wh_wf_status_confirmed'),
        'validated' => _l('wh_wf_status_validated'),
        'rejected'  => _l('reject'),
    ];

    return $labels[$status];
}

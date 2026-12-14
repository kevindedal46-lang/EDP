<?php

function siteContentDefaults(): array
{
    return [
        'home_eyebrow' => ['label' => 'Hero announcement', 'default' => 'In stock — Free shipping over $50', 'max' => 120],
        'home_heading' => ['label' => 'Hero heading', 'default' => 'Every gadget,', 'max' => 120],
        'home_heading_emphasis' => ['label' => 'Hero emphasized heading', 'default' => 'spec\'d before you buy.', 'max' => 120],
        'home_intro' => ['label' => 'Hero description', 'default' => 'Openbox is a small-batch gadget shop. No mystery specs, no marketing fog — every listing ships with the exploded diagram, the real numbers, and the teardown notes we wrote ourselves.', 'max' => 600],
        'trust_units' => ['label' => 'Trust metric 1 value', 'default' => '03', 'max' => 30],
        'trust_units_label' => ['label' => 'Trust metric 1 label', 'default' => 'Units in QC', 'max' => 80],
        'trust_test_days' => ['label' => 'Trust metric 2 value', 'default' => '14', 'max' => 30],
        'trust_test_days_label' => ['label' => 'Trust metric 2 label', 'default' => 'Day Field Test', 'max' => 80],
        'trust_specs' => ['label' => 'Trust metric 3 value', 'default' => '100%', 'max' => 30],
        'trust_specs_label' => ['label' => 'Trust metric 3 label', 'default' => 'Specs Published', 'max' => 80],
        'trust_warranty' => ['label' => 'Trust metric 4 value', 'default' => '2yr', 'max' => 30],
        'trust_warranty_label' => ['label' => 'Trust metric 4 label', 'default' => 'Repair Warranty', 'max' => 80],
        'catalog_label' => ['label' => 'Catalog section label', 'default' => 'Shop — In stock', 'max' => 100],
        'catalog_heading' => ['label' => 'Catalog heading', 'default' => 'Current high-end catalog.', 'max' => 160],
        'process_label' => ['label' => 'Process section label', 'default' => 'From bench to doorstep', 'max' => 100],
        'process_heading' => ['label' => 'Process heading', 'default' => 'What happens after you order.', 'max' => 160],
        'process_1_title' => ['label' => 'Process step 1 title', 'default' => 'Bench test', 'max' => 80],
        'process_1_body' => ['label' => 'Process step 1 description', 'default' => 'Every unit is powered on and checked against its spec sheet before packing.', 'max' => 300],
        'process_2_title' => ['label' => 'Process step 2 title', 'default' => 'Photographed', 'max' => 80],
        'process_2_body' => ['label' => 'Process step 2 description', 'default' => 'We photograph the exact serial you\'ll receive, not a stock render.', 'max' => 300],
        'process_3_title' => ['label' => 'Process step 3 title', 'default' => 'Packed flat', 'max' => 80],
        'process_3_body' => ['label' => 'Process step 3 description', 'default' => 'Molded pulp packaging, no foam, sized to the unit — not the box.', 'max' => 300],
        'process_4_title' => ['label' => 'Process step 4 title', 'default' => 'Tracked ship', 'max' => 80],
        'process_4_body' => ['label' => 'Process step 4 description', 'default' => 'Carrier tracking plus a note from whoever tested your specific unit.', 'max' => 300],
        'contact_heading' => ['label' => 'Contact section heading', 'default' => 'Questions before you order?', 'max' => 160],
        'contact_body' => ['label' => 'Contact section description', 'default' => 'Support replies within one business day. Warranty, shipping, and repair guides are all on the site.', 'max' => 400],
    ];
}

function getSiteContent(PDO $db): array
{
    $content = [];
    foreach ($db->query('SELECT content_key, content_value FROM site_content')->fetchAll() as $row) {
        $content[$row['content_key']] = $row['content_value'];
    }
    return $content;
}

function siteContentValue(array $content, string $key): string
{
    $defaults = siteContentDefaults();
    return (string) ($content[$key] ?? $defaults[$key]['default'] ?? '');
}

function siteContentHtml(array $content, string $key): string
{
    return htmlspecialchars(siteContentValue($content, $key), ENT_QUOTES, 'UTF-8');
}

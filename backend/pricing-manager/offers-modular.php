<?php
declare(strict_types=1);

// Loaded by the authenticated offer management endpoint.
const MAX_OFFER_CENTS = 1000000000;
const OFFER_CONFIG_MARKER = '<script type="application/json" id="offer-config">null</script>';

function roundedOfferPart(int $amount, int $basisPoints): int
{
    return intdiv($amount * $basisPoints + 5000, 10000);
}

function offerConditions(array $input): array
{
    $months = integer($input['termMonths'] ?? 0, 0, 60, 'Laufzeit muss zwischen 0 und 60 Monaten liegen.');
    $method = $input['monthlyPayment'] ?? 'monthly';
    check(in_array($method,['monthly','prepaid'],true),'Ungültiger Zahlungsrhythmus.');
    check($months>0 || $method==='monthly','Vorauszahlung benötigt eine definierte Vertragslaufzeit.');
    $discount = integer($input['discountBp'] ?? 0, 0, 10000, 'Ungültiger Angebotsrabatt.');
    $combo = ($input['seoSocialCombo'] ?? false) === true;
    $contract = ($input['v16Contract'] ?? false) === true;
    $comboBp = integer($input['comboBp'] ?? 500, 0, 10000, 'Ungültiger Kombirabatt.');
    $termBp = integer($input['term12Bp'] ?? 500, 0, 10000, 'Ungültiger Laufzeitrabatt.');
    $prepayBp = integer($input['prepayBp'] ?? 500, 0, 10000, 'Ungültiger Vorauszahlungsrabatt.');
    $personalBp = integer($input['personalBp'] ?? 0, 0, 10000, 'Ungültiger persönlicher Rabatt.');
    check(!$contract || in_array($months,[6,12],true),'V16-Vertragsmodell benötigt 6 oder 12 Monate als Vorauswahl.');
    check(!($combo || $contract) || $discount === 0, 'Für das V16-Modell den persönlichen Rabatt statt des allgemeinen Angebotsrabatts verwenden.');
    return [
        'termMonths' => $months,
        'monthlyPayment' => $method,
        'discountBp' => $discount,
        'seoSocialCombo' => $combo,
        'comboBp' => $comboBp,
        'v16Contract' => $contract,
        'term12Bp' => $termBp,
        'prepayBp' => $prepayBp,
        'personalBp' => $personalBp,
        'paymentTerms' => field($input['paymentTerms'] ?? '', 1600),
        'reverseCharge' => ($input['reverseCharge'] ?? false) === true,
    ];
}

function offerPublicConfig(array $offer): array
{
    $customer = $offer['customer'];
    $lines = [];
    foreach ($offer['lines'] as $line) {
        $lines[] = [
            'id' => $line['id'],
            'title' => $line['title'],
            'description' => $line['description'],
            'unit' => $line['unit'],
            'quantity' => $line['quantity'],
            'unitCents' => $line['unitCents'],
            'discountBp' => $line['discountBp'],
            'netCents' => $line['netCents'],
            'estimated' => ($line['priceMode'] ?? 'fixed') === 'from',
            'cycle' => $line['cycle'],
            'comboRole' => $line['comboRole'] ?? '',
            'recommended' => $line['recommended'] ?? false,
            'defaultSelected' => $line['defaultSelected'] ?? false,
            'referenceCents' => $line['referenceCents'] ?? null,
            'referenceLabel' => $line['referenceLabel'] ?? '',
            'displayQuantity' => $line['displayQuantity'] ?? '',
            'contentUnits' => $line['contentUnits'] ?? null,
            'contentUnitLabel' => $line['contentUnitLabel'] ?? '',
            'group' => $line['choiceGroup'] ?? '',
            'ref' => $line['ref'],
            'constraints' => $line['source']['constraints'] ?? [],
            'due' => $line['due'] ?? '',
        ];
    }
    return [
        'schemaVersion' => 2,
        'approved' => true,
        'preview' => $offer['status'] !== 'approved',
        'company' => $customer['company'],
        'contact' => $customer['contact'],
        'number' => $offer['number'],
        'subject' => $offer['subject'],
        'validUntil' => $offer['validUntil'],
        'terms' => $offer['terms'],
        'conditions' => offerConditions($offer['conditions'] ?? []),
        'lines' => $lines,
    ];
}

function renderModularOffer(array $offer, string $templatePath): string
{
    $template = is_file($templatePath) ? file_get_contents($templatePath) : false;
    check(is_string($template) && substr_count($template, OFFER_CONFIG_MARKER) === 1, 'Die zentrale V16-Vorlage ist nicht verfügbar.');
    $payload = '<script type="application/json" id="offer-config">' . jsonOut(offerPublicConfig($offer)) . '</script>';
    $html = str_replace(OFFER_CONFIG_MARKER, $payload, $template);
    check(strlen($html) <= 200000, 'Angebot ist zu groß für einen Kundenlink. Bitte Positionen aufteilen.');
    return $html;
}

function offerLinkRecord(string $directory, ?string $hash): ?array
{
    if ($hash === null || !preg_match('/\A[a-f0-9]{64}\z/', $hash)) return null;
    $path = $directory . '/' . $hash . '.json';
    if (!is_file($path) || is_link($path)) return null;
    $raw = @file_get_contents($path, false, null, 0, 250001);
    if (!is_string($raw) || strlen($raw) > 250000) return null;
    return json_decode($raw, true, 32);
}

function offerWriteLink(string $path, array $record): void
{
    $raw = json_encode($record, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    check(strlen($raw) <= 250000, 'Angebot überschreitet die veröffentlichbare Dateigröße.');
    $temp = dirname($path) . '/.offer-' . bin2hex(random_bytes(16));
    try {
        if (file_put_contents($temp, $raw) !== strlen($raw) || !chmod($temp, 0600) || !rename($temp, $path)) {
            throw new RuntimeException('Could not persist customer offer');
        }
    } finally {
        if (is_file($temp)) unlink($temp);
    }
}

function offerLinkStatus(string $directory, array $offer): array
{
    $record = offerLinkRecord($directory, $offer['linkHash'] ?? null);
    if ($record && isset($record['expiresAt']) && strtotime($record['expiresAt']) > time()) {
        return ['state' => 'active', 'expiresAt' => $record['expiresAt']];
    }
    $state = !empty($offer['linkRevokedAt']) ? 'revoked' : (empty($offer['linkHash']) ? 'none' : 'expired');
    return ['state' => $state, 'expiresAt' => $record['expiresAt'] ?? $offer['linkLastExpiry'] ?? null];
}

function offerLinkExpiry(array $offer, int $days, DateTimeImmutable $now): string
{
    $offerUntil = new DateTimeImmutable($offer['validUntil'] . ' 23:59:59', new DateTimeZone('Europe/Berlin'));
    $expires = $now->modify('+' . $days . ' days');
    $earliest = min($expires, $offerUntil);
    check($earliest > $now, 'Die Angebotsgültigkeit ist abgelaufen. Bitte eine neue Angebotsversion erstellen.');
    return $earliest->setTimezone(new DateTimeZone('UTC'))->format(DateTimeInterface::ATOM);
}

/** The caller holds the offer-store lock through snapshot creation and state write. */
function manageOfferLink(array &$offer, array $input, string $directory, string $template, DateTimeImmutable $now): array
{
    $action = $input['action'];
    check($offer['status'] === 'approved' || $action === 'revokeLink', 'Nur freigegebene Angebote können veröffentlicht werden.');
    $hash = $offer['linkHash'] ?? null;
    $record = offerLinkRecord($directory, $hash);
    $active = $record && strtotime($record['expiresAt']) > $now->getTimestamp();
    if ($action === 'publishLink') {
        check(!$active, 'Es gibt schon einen aktiven Link für dieses Angebot.');
        $days = integer($input['days'] ?? 30, 1, 60, 'Linklaufzeit muss zwischen 1 und 60 Tagen liegen.');
        $expiresAt = offerLinkExpiry($offer, $days, $now);
        $html = renderModularOffer($offer, $template);
        if (!is_dir($directory) || is_link($directory)) throw new RuntimeException('Protected storage unavailable');
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $file = $directory . '/' . $hash . '.json';
        $display = $offer['customer']['company'] ?: $offer['customer']['contact'];
        offerWriteLink($file, [
            'schemaVersion' => 2,
            'customer' => ['displayName' => $display],
            'packages' => [],
            'createdAt' => $now->format(DateTimeInterface::ATOM),
            'expiresAt' => $expiresAt,
            'html' => $html,
            'htmlSha256' => hash('sha256', $html),
        ]);
        $offer['linkHash'] = $hash;
        $offer['linkLastExpiry'] = $expiresAt;
        unset($offer['linkRevokedAt']);
        return ['url' => '/angebote/?t=' . $token, 'rollback' => [$file, null]];
    }
    if ($action === 'renewLink') {
        check($active, 'Nur ein aktiver Link kann verlängert werden.');
        $days = integer($input['days'] ?? 30, 1, 60, 'Linklaufzeit muss zwischen 1 und 60 Tagen liegen.');
        $expiry = offerLinkExpiry($offer, $days, $now);
        check(strtotime($expiry) > strtotime($record['expiresAt']), 'Die neue Laufzeit muss länger sein und innerhalb der Angebotsgültigkeit liegen.');
        $file = $directory . '/' . $hash . '.json';
        offerWriteLink($file, array_replace($record, ['expiresAt' => $expiry]));
        $offer['linkLastExpiry'] = $expiry;
        return ['rollback' => [$file, $record]];
    }
    check($action === 'revokeLink' && $active, 'Kein aktiver Link zum Widerrufen vorhanden.');
    $file = $directory . '/' . $hash . '.json';
    if (!unlink($file)) throw new RuntimeException('Could not revoke customer offer');
    $offer['linkRevokedAt'] = $now->format(DateTimeInterface::ATOM);
    return ['rollback' => [$file, $record]];
}

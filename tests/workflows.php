<?php
declare(strict_types=1);

function workflow_request(CurlHandle $browser, string $address, string $path, ?array $form = null,
                          bool $multipart = false): array
{
    curl_setopt($browser, CURLOPT_URL, "http://$address$path");
    if ($form === null) {
        curl_setopt($browser, CURLOPT_HTTPGET, true);
    } else {
        curl_setopt($browser, CURLOPT_POSTFIELDS, $multipart ? $form : http_build_query($form));
    }
    $body = curl_exec($browser);
    check($body !== false, curl_error($browser));
    return [(int) curl_getinfo($browser, CURLINFO_HTTP_CODE), $body, curl_getinfo($browser, CURLINFO_REDIRECT_URL)];
}

function workflow_field(string $body, string $field): string
{
    check(preg_match('/name="' . $field . '" value="([a-f0-9]+)"/', $body, $match) === 1,
        "Expected the $field field in the response: " . strip_tags(substr($body, 0, 400)));
    return $match[1];
}

function run_workflow_checks(string $address, string $file, string $log): void
{
    $browser = curl_init();
    curl_setopt_array($browser, [CURLOPT_COOKIEFILE => '', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
    [$status, $body] = workflow_request($browser, $address, '/login');
    check($status === 200, 'Could not load sign-in.');
    $csrf = ['_csrf' => workflow_field($body, '_csrf')];
    [$status] = workflow_request($browser, $address, '/login', $csrf + ['username' => 'tester', 'password' => 'test']);
    check($status === 303, 'Fixture sign-in failed.');

    file_put_contents($file, "Title,Platform,Developer\nExisting game,SNES,Studio X\nAnother game,SNES,Studio Y\n");
    [$status, $body] = workflow_request($browser, $address, '/import', $csrf + [
        'csv' => new CURLFile($file, 'text/csv', 'collection.csv'), 'create_titles' => '1',
    ], true);
    check($status === 200 && str_contains($body, 'Already on shelf.'), 'Preview should show duplicate warnings.');
    $token = workflow_field($body, 'token');
    [$status, $body] = workflow_request($browser, $address, '/import/review.csv', $csrf + ['token' => $token]);
    check($status === 200 && str_contains($body, 'Already on shelf.'), 'Review CSV should include row issues.');
    [$status, $body] = workflow_request($browser, $address, '/import/review', $csrf + [
        'token' => $token, 'skip' => ['2'], 'review_complete' => '1',
    ]);
    check($status === 200 && str_contains($body, '1 skipped'), 'Skipping a duplicate should refresh the preview.');
    $token = workflow_field($body, 'token');
    [$status, $body] = workflow_request($browser, $address, '/import/apply', $csrf + ['token' => $token]);
    check($status === 200 && str_contains($body, 'Import complete'), 'Reviewed import should commit.');
    [$status] = workflow_request($browser, $address, '/import/apply', $csrf + ['token' => $token]);
    check($status === 303, 'Import confirmation should be single use.');

    [$status] = workflow_request($browser, $address, '/items/filters', $csrf + ['name' => 'Only SNES', 'platform' => 'snes']);
    check($status === 303, 'Saving a filter should return to the collection.');
    [$status, $body] = workflow_request($browser, $address, '/items?platform=snes');
    check($status === 200 && str_contains($body, 'Only SNES') && str_contains($body, 'Review selected items')
        && str_contains($body, 'Review all editable matches') && str_contains($body, 'data-select-page'),
        'Collection should expose separate selected and all-matches actions.');

    [$status, $body] = workflow_request($browser, $address, '/items/bulk/review', $csrf + ['item_ids' => ['4']]);
    check($status === 200 && str_contains($body, 'Existing game'), 'Bulk preview should list affected entries.');
    [$status, $body] = workflow_request($browser, $address, '/items/bulk/apply', $csrf + [
        'token' => workflow_field($body, 'token'), 'condition' => 'good', 'location' => '6', 'tags' => 'Reviewed',
    ]);
    check($status === 200 && str_contains($body, 'Updated'), 'Bulk apply should report each update.');

    file_put_contents($file, 'photo fixture');
    $quick = ['title' => 'Quick game', 'platform_id' => '3', 'category_id' => '5'];
    [$status] = workflow_request($browser, $address, '/items/quick-add', $csrf + $quick + [
        'action' => 'draft', 'photo' => new CURLFile($file, 'image/jpeg', 'photo.jpg'),
    ], true);
    check($status === 303, 'Quick add should save an unpublished draft.');
    [$status, $body] = workflow_request($browser, $address, '/items/quick-add');
    check($status === 200 && str_contains($body, 'Quick game') && str_contains($body, 'photo.jpg'),
        'Reopening quick add should restore the draft and attached photo.');
    [$status, , $location] = workflow_request($browser, $address, '/items/quick-add', $csrf + $quick);
    check($status === 303 && str_ends_with($location, '/items/7'), 'Publishing the draft should open the new item.');

    [$status, $body] = workflow_request($browser, $address, '/items/8/links');
    check($status === 200 && str_contains($body, 'Where is it used?') && str_contains($body, 'Installed in')
        && str_contains($body, 'Host machine') && str_contains($body, 'Workshop › Cabinet')
        && str_contains($body, 'Compatible machine model'), 'The relationship page should show usage and storage.');
    [$status, $body] = workflow_request($browser, $address, '/items/8');
    check($status === 200 && str_contains($body, 'Maintenance history') && str_contains($body, 'Resoldered connector')
        && str_contains($body, 'Board photo'), 'The hardware page should show maintenance work and its photo.');
    $maintenance = ['kind' => 'repair', 'happened_on' => '2025-01-03', 'note' => 'Tested', 'photo_id' => '11'];
    [$status, , $location] = workflow_request($browser, $address, '/items/8/maintenance', $csrf + $maintenance);
    check($status === 303 && str_ends_with($location, '/items/8#maintenance'), 'Logging work returns to the history.');
    [$status] = workflow_request($browser, $address, '/items/8/maintenance/12', $csrf + $maintenance);
    check($status === 303, 'Updating a maintenance record should redirect.');
    [$status] = workflow_request($browser, $address, '/items/8/maintenance/12/delete', $csrf);
    check($status === 303, 'Removing a maintenance record should redirect.');

    $events = array_map(static fn(string $line): array => json_decode($line, true, flags: JSON_THROW_ON_ERROR),
        file($log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
    check(array_column($events, 0) === ['import', 'import', 'import', 'prefs', 'patch', 'create', 'photo',
                                         'maintenance_create', 'maintenance_put', 'maintenance_delete'],
        'Only explicit workflow actions should write catalogue data.');
    check($events[0][1]['rows'][0][2] === '' && $events[0][1]['titles'] === '0',
        'Import preview must omit values that can create related records.');
    check($events[2][1] === ['commit' => true, 'titles' => '1', 'rows' => [['Another game', 'SNES', 'Studio Y']]],
        'Import must commit the selected original values exactly once.');
    check($events[4][1] === ['location_id' => 6, 'condition' => 'good', 'tags' => ['Existing tag', 'Reviewed']],
        'Bulk apply must preserve existing tags and patch only requested fields.');
    check($events[6][1] === ['name' => 'photo.jpg', 'content' => 'photo fixture'],
        'Publishing must upload the saved photo.');
    $maintenance['photo_id'] = 11;
    check($events[7][1] === $maintenance && $events[8][1] === $maintenance,
        'Maintenance forms should forward the date, type, notes and photo ID.');
}

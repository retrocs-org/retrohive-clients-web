<?php
declare(strict_types=1);

/**
 * CSV import - a client for the engine's own /import API, which is a
 * client for its own import_parse()/import_commit(), which the real web
 * form has used since before this client existed. Dry run by default:
 * every submission previews first, and only actually writes when the
 * "Actually import" box is ticked - matching the engine's own two rules
 * exactly, not a client-side approximation of them.
 *
 * The engine never caches the uploaded file between a dry run and a
 * commit - each call re-parses whatever $_FILES['csv'] holds that
 * request. So this form, like the original, asks for the same file
 * again to actually apply what the dry run just showed - not a UX choice
 * made here, a real constraint of the API underneath it.
 */
function import_index(): void
{
    require_login();
    render('import', ['pageTitle' => 'Import CSV', 'report' => null]);
}

function import_run(): void
{
    require_login();
    csrf_verify();

    $lib = working_library();
    if ($lib === null) {
        flash('error', 'Sign in to a library first.');
        redirect('/login');
    }

    if (!isset($_FILES['csv']) || (int) ($_FILES['csv']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        flash('error', 'Choose a CSV file to upload.');
        redirect('/import');
    }

    $client = CoreEngineClient::forSession();
    [$body, $status] = $client->upload(
        '/import?' . http_build_query([
            'library_id'    => (string) $lib['id'],
            'commit'        => ($_POST['commit'] ?? '') === '1' ? '1' : '0',
            'create_titles' => ($_POST['create_titles'] ?? '') === '1' ? '1' : '0',
        ]),
        'csv',
        $_FILES['csv']['tmp_name'],
        $_FILES['csv']['name']
    );

    if ($status !== 200) {
        $detail = $body['error']['details'] ?? [];
        flash('error', $detail !== [] ? implode(' ', $detail) : ($body['error']['message'] ?? 'Import failed.'));
        render('import', ['pageTitle' => 'Import CSV', 'report' => null]);
        return;
    }

    render('import', ['pageTitle' => 'Import CSV', 'report' => $body['data']]);
}

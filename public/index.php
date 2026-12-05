<?php
declare(strict_types=1);

/**
 * The web application's front controller.
 *
 * Compare this to the monolith's public/index.php: that file requires
 * src/db.php and connects to MySQL before it does anything else. This file
 * has no such line, because it has nothing to connect with - db.php does not
 * exist in this tree. Every request this application answers either renders
 * a template from data CoreEngineClient fetched, or redirects.
 *
 * The route table below is small on purpose: it has exactly what
 * src/controllers/companies.php and src/controllers/auth.php implement, and
 * nothing else. This is the worked example, not the finished application -
 * see MIGRATION.md for the other nine controllers and what converting each
 * of them would take.
 */

// Let the development server serve existing public assets directly.
if (PHP_SAPI === 'cli-server') {
    $requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $assetsDir = __DIR__ . '/assets';
    $file = str_starts_with($requestPath, '/assets/') && !str_contains($requestPath, chr(0))
        ? realpath(__DIR__ . $requestPath) : false;
    if ($file !== false && str_starts_with($file, $assetsDir . DIRECTORY_SEPARATOR) && is_file($file)) {
        return false;
    }
}

define('APP_ROOT', dirname(__DIR__));

/**
 * Work out the prefix this app is mounted under, so it runs equally well at
 * the document root and in a subdirectory like /web - exactly the mechanism
 * the monolith's own public/index.php already uses, ported here now that
 * this app is meant to be mounted alongside it rather than only ever at its
 * own domain root.
 */
$override = getenv('APP_BASE_PATH');
if ($override !== false && $override !== '') {
    $basePath = rtrim('/' . trim($override, '/'), '/');
} else {
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $basePath = str_ends_with($script, '/index.php')
        ? substr($script, 0, -strlen('/index.php'))
        : '';
}
define('BASE_PATH', $basePath === '/' ? '' : $basePath);

// The session cookie, with the flags it has been missing.
//
// This was a bare `session_start()`: no HttpOnly, no SameSite, no Secure. The
// cookie holds a signed-in session, and any script on the page could read it,
// any cross-site form could send it, and a browser would put it on a plain-http
// request. The engine has set all three since it had sessions at all - see
// `open_session()` in its src/auth.php - and this client simply never did.
//
// `secure` follows the request: HTTPS directly, or X-Forwarded-Proto from the
// proxy that terminated it. Unlike the engine there is no trusted-proxy list
// here to check it against - this client holds no credentials and has no
// configuration of its own - so the header is taken as given. Setting Secure on
// a plain-http development instance would be worse: the browser drops the
// cookie and nobody can sign in at all.
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => BASE_PATH === '' ? '/' : BASE_PATH,
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => ($_SERVER['HTTPS'] ?? '') !== ''
               || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
]);
session_start();

require APP_ROOT . '/src/version.php';
require APP_ROOT . '/src/helpers.php';
require APP_ROOT . '/src/CoreEngineClient.php';
require APP_ROOT . '/src/identity.php';
require APP_ROOT . '/src/controllers/auth.php';
require APP_ROOT . '/src/controllers/companies.php';
require APP_ROOT . '/src/controllers/titles.php';
require APP_ROOT . '/src/controllers/locations.php';
require APP_ROOT . '/src/controllers/labels.php';
require APP_ROOT . '/src/controllers/tags.php';
require APP_ROOT . '/src/controllers/platforms.php';
require APP_ROOT . '/src/controllers/categories.php';
require APP_ROOT . '/src/controllers/manage.php';
require APP_ROOT . '/src/controllers/people.php';
require APP_ROOT . '/src/controllers/credit_roles.php';
require APP_ROOT . '/src/controllers/items.php';
require APP_ROOT . '/src/controllers/search.php';
require APP_ROOT . '/src/controllers/item_workflows.php';
require APP_ROOT . '/src/controllers/collection_health.php';
require APP_ROOT . '/src/controllers/bulk_jobs.php';
require APP_ROOT . '/src/controllers/profile_libraries.php';
require APP_ROOT . '/src/controllers/metadata_lookup.php';
require APP_ROOT . '/src/controllers/environments.php';
require APP_ROOT . '/src/controllers/dashboard.php';
require APP_ROOT . '/src/controllers/hardware_models.php';
require APP_ROOT . '/src/controllers/software_models.php';
require APP_ROOT . '/src/controllers/import.php';
require APP_ROOT . '/src/controllers/profile.php';
require APP_ROOT . '/src/controllers/tokens.php';
require APP_ROOT . '/src/controllers/access.php';
require APP_ROOT . '/src/controllers/libraries.php';
require APP_ROOT . '/src/controllers/metadata_providers.php';
require APP_ROOT . '/src/controllers/auth_methods.php';
require APP_ROOT . '/src/controllers/notifications.php';
require APP_ROOT . '/src/controllers/admin_settings.php';
require APP_ROOT . '/src/controllers/admin_logs.php';
require APP_ROOT . '/src/controllers/maintenance.php';
require APP_ROOT . '/src/controllers/manage_libraries.php';
require APP_ROOT . '/src/controllers/notification_prefs.php';
require APP_ROOT . '/src/controllers/manage_users.php';
require APP_ROOT . '/src/controllers/system_status.php';

/** Redirects to sign-in if this session holds no token. Nothing more - the
 *  engine itself is still the one place a revoked or expired token is
 *  discovered, on the next request that actually needs it to work. */
function require_login(): void
{
    if (!isset($_SESSION['api_token'])) {
        flash('error', 'Sign in first.');
        redirect('/login');
    }
}

$method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$path   = rtrim(parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/', '/') ?: '/';
if (BASE_PATH !== '' && str_starts_with($path, BASE_PATH)) {
    $path = substr($path, strlen(BASE_PATH));
    $path = $path === '' ? '/' : $path;
}

$routes = [
    ['GET',  '#^/login$#',              fn() => auth_login_form()],
    ['POST', '#^/login$#',              fn() => auth_login()],
    ['POST', '#^/logout$#',             fn() => auth_logout()],
    ['GET',  '#^/verify$#',             fn() => verify_email()],
    ['POST', '#^/verify/resend$#',      fn() => verify_resend()],
    ['GET',  '#^/register$#',           fn() => auth_register_form('register')],
    ['POST', '#^/register$#',           fn() => auth_register_submit('register')],
    ['GET',  '#^/join/([^/]+)$#',       fn($t) => auth_register_form('join', $t)],
    ['POST', '#^/join/([^/]+)$#',       fn($t) => auth_register_submit('join', $t)],
    ['GET',  '#^/invite/([^/]+)$#',     fn($t) => auth_register_form('invite', $t)],
    ['POST', '#^/invite/([^/]+)$#',     fn($t) => auth_register_submit('invite', $t)],

    ['GET',  '#^/companies$#',          function () { require_login(); companies_index(); }],
    ['POST', '#^/companies$#',          function () { require_login(); companies_store(); }],
    // The editor is on the list page now; these two keep working so a bookmark
    // or an older link lands on it rather than on nothing.
    ['GET',  '#^/companies/new$#',      function () { require_login(); redirect('/companies', ['edit' => 'new']); }],
    ['POST', '#^/companies/([a-z0-9-]+)/logo$#',
                                        function ($slug) { require_login(); companies_logo($slug); }],
    ['GET',  '#^/companies/([a-z0-9-]+)/edit$#',
                                        function ($slug) { require_login(); redirect('/companies', ['edit' => $slug]); }],

    ['POST', '#^/companies/([a-z0-9-]+)$#',
                                         function ($slug) { require_login(); companies_update_action($slug); }],
    ['GET',  '#^/companies/([a-z0-9-]+)$#',
                                         function ($slug) { require_login(); companies_show($slug); }],

    // The old address, kept and redirecting.
    //
    // "Developers" was always too narrow - a manufacturer is not a developer -
    // and the page, the menu and the heading all say Companies now. A bookmark
    // is not somebody's mistake, so the old path answers rather than 404s, and
    // the redirect carries the rest of the address with it.
    ['GET',  '#^/developers$#',         function () { redirect('/companies', $_GET); }],
    ['GET',  '#^/developers/([a-z0-9-]+)/edit$#',
                                        function ($slug) { redirect('/companies', ['edit' => $slug]); }],
    ['GET',  '#^/developers/([a-z0-9-]+)$#',
                                        function ($slug) { redirect('/companies/' . $slug); }],

    ['GET',  '#^/titles$#',             function () { require_login(); titles_index(); }],
    ['POST', '#^/titles$#',             function () { require_login(); titles_store(); }],
    ['GET',  '#^/titles/new$#',         function () { require_login(); titles_new(); }],
    ['GET',  '#^/titles/search$#',      function () { titles_search_json(); }],
    ['GET',  '#^/titles/(\d+)$#',       function ($id) { require_login(); titles_show((int) $id); }],
    ['GET',  '#^/titles/(\d+)/edit$#',  function ($id) { require_login(); titles_edit((int) $id); }],
    ['POST', '#^/titles/(\d+)$#',       function ($id) { require_login(); titles_update_action((int) $id); }],
    ['POST', '#^/titles/(\d+)/credits$#',
                                         function ($id) { require_login(); titles_credits_save((int) $id); }],

    ['GET',  '#^/labels$#', function () { require_login(); catalogue_labels(); }],
    ['GET',  '#^/items/(\d+)/label$#', function ($id) { require_login(); catalogue_labels((int) $id); }],
    ['GET',  '#^/locations/inventory$#', function () { locations_inventory_open(); }],
    ['POST', '#^/locations/inventory$#', function () { require_login(); locations_inventory(); }],
    ['GET',  '#^/locations$#',          function () { require_login(); locations_index(); }],
    ['POST', '#^/locations$#',          function () { require_login(); locations_save(); }],

    ['GET',  '#^/tags$#',               function () { require_login(); tags_index(); }],
    ['GET',  '#^/tags/new$#',           function () { require_login(); tags_new(); }],
    ['POST', '#^/tags$#',               function () { require_login(); tags_save(); }],

    ['GET',  '#^/platforms$#',          function () { require_login(); platforms_index(); }],
    ['GET',  '#^/platforms/new$#',      function () { require_login(); platforms_new(); }],
    ['POST', '#^/platforms$#',          function () { require_login(); platforms_save(); }],

    ['GET',  '#^/categories$#',         function () { require_login(); categories_index(); }],
    ['POST', '#^/categories$#',         function () { require_login(); categories_save(); }],
    ['POST', '#^/items/(\d+)/observations$#',      function ($id) { require_login(); items_observation((int) $id); }],
    ['POST', '#^/categories/(\d+)/sources$#',      function ($id) { require_login(); categories_source_set((int) $id); }],
    ['POST', '#^/categories/(\d+)/image$#',        function ($id) { require_login(); categories_image_upload((int) $id); }],
    ['POST', '#^/categories/(\d+)/image/remove$#', function ($id) { require_login(); categories_image_remove((int) $id); }],

    ['GET',  '#^/manage$#',             function () { require_login(); manage_index(); }],

    ['GET',  '#^/people$#',             function () { require_login(); people_index(); }],
    ['POST', '#^/people$#',             function () { require_login(); people_store(); }],
    ['GET',  '#^/people/new$#',         function () { require_login(); people_new(); }],
    ['GET',  '#^/people/(\d+)/edit$#',
                                         function ($id) { require_login(); people_edit((int) $id); }],
    ['POST', '#^/people/(\d+)$#',
                                         function ($id) { require_login(); people_update_action((int) $id); }],

    ['GET',  '#^/credit-roles$#',       function () { require_login(); credit_roles_index(); }],
    ['GET',  '#^/credit-roles/new$#',   function () { require_login(); credit_roles_new(); }],
    ['POST', '#^/credit-roles$#',       function () { require_login(); credit_roles_save(); }],

    ['GET',  '#^/search$#',             function () { require_login(); collection_search(); }],
    ['GET',  '#^/items$#',              function () { require_login(); items_index(); }],
    ['POST', '#^/items$#',              function () { require_login(); items_store(); }],
    ['GET',  '#^/items/new$#',          function () { require_login(); items_new(); }],
    ['GET',  '#^/titles/(\d+)/copies$#', function ($id) { require_login(); titles_compare_copies((int) $id); }],
    ['GET',  '#^/items/(\d+)/copy-unlink$#', function ($id) { require_login(); items_unlink_copy_review((int) $id); }],
    ['POST', '#^/items/(\d+)/copy-unlink$#', function ($id) { require_login(); items_unlink_copy_apply((int) $id); }],
    ['GET',  '#^/items/health/next$#', function () { require_login(); items_cleanup_next(); }],
    ['GET',  '#^/items/health$#', function () { require_login(); items_library_health(); }],
    ['GET',  '#^/items/(\d+)/copy-links$#', function ($id) { require_login(); items_link_copies_review((int) $id); }],
    ['POST', '#^/items/(\d+)/copy-links$#', function ($id) { require_login(); items_link_copies_apply((int) $id); }],
    ['GET',  '#^/items/quick-add$#',    function () { require_login(); items_quick_add(); }],
    ['GET',  '#^/items/quick-add/thumbnail/(\d+)$#', function ($id) { require_login(); quick_add_thumbnail((int) $id); }],
    ['POST', '#^/items/quick-add/capture$#', function () { require_login(); quick_add_capture_json(); }],
    ['POST', '#^/items/quick-add$#',    function () { require_login(); items_quick_store(); }],
    ['POST', '#^/items/filters$#',      function () { require_login(); item_filter_save(); }],
    ['POST', '#^/items/filters/delete$#', function () { require_login(); item_filter_delete(); }],
    ['GET',  '#^/items/bulk/jobs$#', function () { require_login(); items_bulk_job_history(); }],
    ['POST', '#^/items/bulk/jobs$#', function () { require_login(); items_bulk_job_preview(); }],
    ['GET',  '#^/items/bulk/jobs/(\d+)$#', function ($id) { require_login(); items_bulk_job_status((int) $id); }],
    ['POST', '#^/items/bulk/jobs/(\d+)$#', function ($id) { require_login(); items_bulk_job_submit((int) $id); }],
    ['GET',  '#^/items/bulk/jobs/(\d+)/results\.csv$#', function ($id) { require_login(); items_bulk_job_download((int) $id); }],
    ['POST', '#^/items/bulk/review$#',  function () { require_login(); items_bulk_review(); }],
    ['POST', '#^/items/bulk/apply$#',   function () { require_login(); items_bulk_apply(); }],
    ['GET',  '#^/items/(\d+)$#',        function ($id) { require_login(); items_show((int) $id); }],
    ['GET',  '#^/items/(\d+)/edit$#',   function ($id) { require_login(); items_edit((int) $id); }],
    ['POST', '#^/items/(\d+)/fitted$#',        function ($id) { require_login(); items_fitted_install((int) $id); }],
    ['POST', '#^/items/(\d+)/fitted/remove$#', function ($id) { require_login(); items_fitted_remove((int) $id); }],
    ['POST', '#^/items/(\d+)/installed-in$#',  function ($id) { require_login(); items_installed_in_save((int) $id); }],
    ['GET',  '#^/metadata/lookup$#',    function () { require_login(); metadata_lookup_form(); }],
    ['POST', '#^/metadata/apply$#',     function () { require_login(); metadata_lookup_apply(); }],
    ['POST', '#^/items/(\d+)$#',        function ($id) { require_login(); items_update_action((int) $id); }],
    ['POST', '#^/items/(\d+)/images$#',
                                         function ($id) { require_login(); items_images_upload((int) $id); }],
    // One route, two actions, decided by the hidden `action` field - the same
    // shape the category and model forms already use, so a photo's delete
    // button and its "move to the other gallery" button can sit side by side
    // in one row without a second endpoint.
    // Approving or refusing a photograph that is waiting. Not under /items,
    // because the queue that lists them is the library's and the person acting
    // on one has come from there, not from the entry.
    ['POST', '#^/images/(\d+)/approve$#',
                                         function ($id) { require_login(); images_decide((int) $id, true); }],
    ['POST', '#^/images/(\d+)/reject$#',
                                         function ($id) { require_login(); images_decide((int) $id, false); }],
    ['POST', '#^/admin/users/(\d+)/avatar/(approve|reject)$#',
                                         function ($id, $what) { require_login(); admin_avatar_decide((int) $id, $what === 'approve'); }],
    ['POST', '#^/items/(\d+)/images/(\d+)$#',
                                         function ($id, $imgId) {
                                             require_login();
                                             // Four actions on one route, told
                                             // apart by which was asked for.
                                             // Delete is the fall-through and
                                             // stays last, so an unrecognised
                                             // action cannot reach it by
                                             // accident - it is named too.
                                             $do = (string) ($_POST['action'] ?? '');
                                             if ($do === 'cover') {
                                                 items_images_cover((int) $id, (int) $imgId);
                                             }
                                             if ($do === 'move') {
                                                 items_images_move((int) $id, (int) $imgId);
                                             }
                                             if ($do === 'describe') {
                                                 items_images_describe((int) $id, (int) $imgId);
                                             }
                                             if ($do === 'delete') {
                                                 items_images_delete((int) $id, (int) $imgId);
                                             }
                                             redirect('/items/' . (int) $id);
                                         }],
    ['GET',  '#^/items/(\d+)/photos$#',
                                         function ($id) { require_login(); items_photos((int) $id); }],
    ['GET',  '#^/maintenance-reminders$#', function () { require_login(); items_maintenance_reminders(); }],
    ['POST', '#^/items/(\d+)/maintenance-reminder$#',
                                         function ($id) { require_login(); items_maintenance_reminder((int) $id); }],
    ['POST', '#^/items/(\d+)/maintenance$#',
                                         function ($id) { items_maintenance_save((int) $id); }],
    ['POST', '#^/items/(\d+)/maintenance/(\d+)$#',
                                         function ($id, $entryId) { items_maintenance_save((int) $id, (int) $entryId); }],
    ['POST', '#^/items/(\d+)/maintenance/(\d+)/delete$#',
                                         function ($id, $entryId) { items_maintenance_save((int) $id, (int) $entryId, true); }],
    ['GET',  '#^/items/(\d+)/links$#',
                                         function ($id) { require_login(); items_links_index((int) $id); }],
    ['POST', '#^/items/(\d+)/links$#',
                                         function ($id) { require_login(); items_links_create((int) $id); }],
    ['POST', '#^/items/(\d+)/links/(\d+)$#',
                                         function ($id, $linkId) { require_login(); items_links_delete((int) $id, (int) $linkId); }],

    ['GET',  '#^/environments$#',       function () { require_login(); environments_index(); }],
    ['GET',  '#^/environments/new$#',   function () { require_login(); environments_new(); }],
    ['POST', '#^/environments$#',       function () { require_login(); environments_save(); }],

    ['POST', '#^/hardware-models/(\d+)/parts/(\d+)/evidence$#',
                                         function ($model, $item) { require_login(); hardware_models_part_evidence((int) $model, (int) $item); }],
    ['GET',  '#^/hardware-models/(\d+)/parts$#',
                                         function ($id) { require_login(); hardware_models_parts((int) $id); }],
    ['GET',  '#^/hardware-models$#',           function () { require_login(); hardware_models_index(); }],
    ['POST', '#^/hardware-models$#',           function () { require_login(); hardware_models_store(); }],
    ['GET',  '#^/hardware-models/new$#',       function () { require_login(); hardware_models_new(); }],
    ['GET',  '#^/hardware-models/(\d+)/edit$#',
                                                function ($id) { require_login(); hardware_models_edit((int) $id); }],
    ['POST', '#^/hardware-models/(\d+)$#',
                                                function ($id) { require_login(); hardware_models_update_action((int) $id); }],

    ['GET',  '#^/software-models$#',           function () { require_login(); software_models_index(); }],
    ['POST', '#^/software-models$#',           function () { require_login(); software_models_store(); }],
    ['GET',  '#^/software-models/new$#',       function () { require_login(); software_models_new(); }],
    ['GET',  '#^/software-models/(\d+)/edit$#',
                                                function ($id) { require_login(); software_models_edit((int) $id); }],
    ['POST', '#^/software-models/(\d+)$#',
                                                function ($id) { require_login(); software_models_update_action((int) $id); }],

    ['GET',  '#^/import$#',                    function () { require_login(); import_index(); }],
    ['POST', '#^/import$#',                    function () { require_login(); import_run(); }],
    ['POST', '#^/import/review$#',             function () { require_login(); import_decide(); }],
    ['POST', '#^/import/apply$#',              function () { require_login(); import_apply(); }],
    ['POST', '#^/import/review\.csv$#',        function () { require_login(); import_download(); }],

    ['GET',  '#^/profile$#',                   function () { require_login(); profile_index(); }],
    ['POST', '#^/profile$#',                   function () { require_login(); profile_save(); }],
    ['POST', '#^/profile/avatar$#',             function () { require_login(); profile_avatar_upload(); }],
    ['GET',  '#^/profile/access$#',             function () { require_login(); profile_libraries_index(); }],
    ['POST', '#^/profile/access/members/(\d+)$#',
                                                  function ($id) { require_login(); profile_library_member_grant((int) $id); }],
    ['POST', '#^/profile/access/members/(\d+)/(\d+)$#',
                                                  function ($id, $mid) { require_login(); profile_library_member_revoke((int) $id, (int) $mid); }],
    ['POST', '#^/profile/access/delete/(\d+)$#',
                                                  function ($id) { require_login(); profile_library_delete((int) $id); }],
    ['POST', '#^/libraries/(\d+)/invite/(accept|decline)$#',
                                                  function ($id, $a) { require_login(); profile_library_invite_respond((int) $id, $a); }],
    ['POST', '#^/libraries/(\d+)/ownership/(accept|decline)$#',
                                                  function ($id, $a) { require_login(); profile_library_ownership_respond((int) $id, $a); }],
    ['POST', '#^/libraries/(\d+)/join$#',        function ($id) { require_login(); profile_library_join((int) $id); }],
    ['POST', '#^/libraries/(\d+)/leave$#',       function ($id) { require_login(); profile_library_leave((int) $id); }],

    ['GET',  '#^/appearance$#',         function () { appearance_show(); }],
    ['POST', '#^/appearance$#',         function () { appearance_save(); }],
    ['GET',  '#^/tokens$#',                    function () { require_login(); tokens_index(); }],
    ['POST', '#^/tokens$#',                    function () { require_login(); tokens_save(); }],

    ['GET',  '#^/access$#',                    function () { require_login(); access_index(); }],
    ['POST', '#^/access$#',                    function () { require_login(); access_save(); }],

    ['GET',  '#^/libraries/new$#',             function () { require_login(); library_new_form(); }],
    ['POST', '#^/libraries$#',                 function () { require_login(); library_create(); }],
    ['GET',  '#^/libraries/(\d+)/edit$#',
                                                function ($id) { require_login(); library_edit_form((int) $id); }],
    ['GET',  '#^/libraries/(\d+)/contents$#',
                                                function ($id) { require_login(); library_contents_index((int) $id); }],
    ['POST', '#^/libraries/(\d+)$#',
                                                function ($id) { require_login(); library_edit_save((int) $id); }],
    ['POST', '#^/libraries/(\d+)/populate$#',
                                                function ($id) { require_login(); library_populate_action((int) $id); }],
    ['POST', '#^/libraries/(\d+)/platform-mapping$#',
                                                function ($id) { require_login(); library_platform_mapping((int) $id); }],
    ['POST', '#^/libraries/(\d+)/ownership/offer$#',
                                        function ($id) { library_ownership_offer((int) $id); }],
    ['GET',  '#^/libraries/(\d+)/invitable$#',
                                        function ($id) { library_invitable_json((int) $id); }],
    ['POST', '#^/libraries/(\d+)/maintenance/([a-z_]+)$#',
                                        function ($id, $job) { require_login(); library_maintenance_run((int) $id, (string) $job); }],
    ['POST', '#^/libraries/(\d+)/members$#',
                                                function ($id) { require_login(); library_members_invite((int) $id); }],
    ['POST', '#^/libraries/(\d+)/members/(\d+)$#',
                                                function ($id, $mid) { require_login(); library_members_save((int) $id, (int) $mid); }],

    ['GET',  '#^/metadata-providers$#',        function () { require_login(); metadata_providers_index(); }],
    ['POST', '#^/metadata-providers$#',        function () { require_login(); metadata_providers_create(); }],
    ['GET',  '#^/metadata-providers/(\d+)/edit$#',
                                                function ($id) { require_login(); metadata_providers_edit((int) $id); }],
    ['POST', '#^/metadata-providers/(\d+)$#',
                                                function ($id) { require_login(); metadata_providers_save((int) $id); }],

    ['GET',  '#^/auth-methods$#',              function () { require_login(); auth_methods_index(); }],
    ['GET',  '#^/auth-methods/new$#',          function () { require_login(); auth_methods_new_form(); }],
    ['POST', '#^/auth-methods$#',              function () { require_login(); auth_methods_create(); }],
    ['POST', '#^/auth-methods/test$#',         function () { require_login(); auth_methods_test(); }],
    ['POST', '#^/auth-methods/inspect$#',      function () { require_login(); auth_methods_inspect(); }],
    ['GET',  '#^/auth-methods/(\d+)/edit$#',
                                                function ($id) { require_login(); auth_methods_edit((int) $id); }],
    ['POST', '#^/auth-methods/(\d+)$#',
                                                function ($id) { require_login(); auth_methods_save((int) $id); }],
    ['POST', '#^/auth-methods/(\d+)/groups$#',
                                                function ($id) { require_login(); auth_group_maps_create((int) $id); }],
    ['POST', '#^/auth-methods/(\d+)/groups/(\d+)$#',
                                                function ($id, $mid) { require_login(); auth_group_maps_delete((int) $id, (int) $mid); }],

    ['GET',  '#^/notifications$#',             function () { require_login(); notifications_index(); }],
    ['POST', '#^/notifications/read$#',        function () { require_login(); notifications_mark_read(); }],

    ['GET',  '#^/admin/settings$#',            function () { require_login(); admin_settings_index(); }],
    ['POST', '#^/admin/settings$#',            function () { require_login(); admin_settings_save(); }],
    ['POST', '#^/admin/exchange-rates/refresh$#',
                                        function () { require_login(); admin_exchange_rates_refresh(); }],
    ['POST', '#^/admin/update/check$#',        function () { require_login(); admin_update_check(); }],
    ['POST', '#^/admin/logo/(small|large)$#', function ($w) { admin_logo_save($w); }],
    ['POST', '#^/admin/mail/verify$#',        function () { admin_mail_verify(); }],
    ['POST', '#^/admin/registration$#',        function () { require_login(); admin_registration_save(); }],
    ['POST', '#^/admin/logs/prune$#',   function () { admin_logs_prune(); }],
    ['GET',  '#^/admin/logs$#',                function () { require_login(); admin_logs_index(); }],
    ['GET',  '#^/admin/maintenance$#',         function () { require_login(); maintenance_index(); }],
    ['POST', '#^/admin/maintenance$#',         function () { require_login(); maintenance_run(); }],
    ['GET',  '#^/admin/system-status$#',       function () { require_login(); system_status_index(); }],
    ['GET',  '#^/admin/libraries$#',           function () { require_login(); manage_libraries_index(); }],
    ['POST', '#^/admin/libraries/example$#',   function () { require_login(); manage_libraries_create_example(); }],
    ['POST', '#^/admin/libraries/(\d+)/toggle$#',
                                                function ($id) { require_login(); manage_libraries_toggle((int) $id); }],
    ['POST', '#^/admin/libraries/(\d+)/owner$#',
                                                function ($id) { require_login(); manage_libraries_force_owner((int) $id); }],
    ['POST', '#^/admin/libraries/(\d+)/purge$#',
                                                function ($id) { require_login(); manage_libraries_purge((int) $id); }],
    ['GET',  '#^/profile/notifications$#',     function () { require_login(); notification_prefs_index(); }],
    ['POST', '#^/profile/notifications$#',     function () { require_login(); notification_prefs_save(); }],
    ['GET',  '#^/admin/users$#',               function () { require_login(); manage_users_index(); }],
    ['POST', '#^/admin/users$#',               function () { require_login(); manage_users_create(); }],
    ['POST', '#^/admin/users/(\d+)$#',
                                                function ($id) { require_login(); manage_users_save((int) $id); }],

    // The three moved here to sit with /admin/logs and /admin/settings,
    // which were never under /manage - a real inconsistency, not a design
    // choice worth defending. Old links still work rather than 404ing.
    ['GET',  '#^/manage/maintenance$#',        fn() => redirect('/admin/maintenance')],
    ['GET',  '#^/manage/libraries$#',          fn() => redirect('/admin/libraries')],
    ['GET',  '#^/manage/users$#',              fn() => redirect('/admin/users')],

    ['GET',  '#^/$#',                   function () { require_login(); dashboard_index(); }],
];

/*
 * One place that knows what to do when the data cannot be reached.
 *
 * Every controller used to handle this itself, and all forty-three of them
 * handled it the same way: flash an error and render the page regardless. So a
 * database outage produced a fully drawn interface - navigation, library
 * switcher, search box - with a single red line at the top and nothing in it.
 * The menus are themselves API calls, so they drew empty, and the result looked
 * like a catalogue that had lost its contents rather than a server that could
 * not be asked about them.
 *
 * Catching it here rather than fixing forty-three call sites is not laziness: it
 * is the only version that stays true as controllers are added. A new one cannot
 * forget to do this, because it does not have to do anything.
 *
 * Both faults land on the same page, because to the person reading it there is
 * no useful difference between "nothing is listening" and "something is
 * listening and its database is not". The distinction is kept in the log, where
 * it is actionable.
 */
try {
    foreach ($routes as [$verb, $pattern, $handler]) {
        if ($verb === $method && preg_match($pattern, $path, $m)) {
            array_shift($m);
            $handler(...$m);
            exit;
        }
    }

    not_found();
} catch (CoreEngineSignedOut $e) {
    // The credential is dead, so the session built on it is too.
    //
    // Destroyed rather than merely redirected: leaving it in place means the
    // next request carries the same rejected token and lands back here, which
    // from the outside is a sign-in page that will not go away.
    //
    // The engine's own sentence is carried across, because "revoked", "expired"
    // and "that account is closed" are three different things to do next, and
    // only the server knows which happened.
    $message = $e->getMessage();
    $_SESSION = [];
    session_destroy();
    session_start();
    flash('error', $message !== '' ? $message : 'That session has ended. Sign in again.');
    redirect('/login');
} catch (CoreEngineUnreachable $e) {
    engine_down(
        'Temporarily unavailable',
        'This instance cannot reach the service that holds the catalogue. It is usually '
        . 'a restart in progress, and usually brief.',
        'engine unreachable: ' . $e->getMessage()
    );
} catch (CoreEngineUnavailable $e) {
    engine_down(
        'Temporarily unavailable',
        'The service that holds the catalogue is running but cannot reach its database. '
        . 'An administrator will need to look at it.',
        'engine returned ' . $e->getCode() . ': ' . $e->getMessage()
    );
}

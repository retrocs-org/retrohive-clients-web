#!/usr/bin/env python3
"""Exercise the browser client against a seeded, disposable Core Engine."""
import argparse
import base64
import hashlib
from http.cookiejar import CookieJar
import json
import os
from pathlib import Path
import re
import secrets
import socket
import subprocess
import tempfile
import time
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode, urlsplit
from urllib.request import HTTPCookieProcessor, HTTPRedirectHandler, Request, build_opener

ROOT = Path(__file__).resolve().parents[1]
PNG = base64.b64decode(
    "iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAIAAAD91JpzAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAAC0lEQVQImWNgQAYAAA4AAbGa6gYAAAAASUVORK5CYII="
)


class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


class Browser:
    def __init__(self, base):
        self.base = base
        self.opener = build_opener(NoRedirect(), HTTPCookieProcessor(CookieJar()))
        self.csrf = ""

    def request(self, path, *, status=200, form=None, file=None, payload=None, verb=None, token=None):
        data, headers = None, {}
        if file:
            boundary = secrets.token_hex(16)
            chunks = [
                (f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n').encode()
                for key, value in (form or {}).items()
            ]
            field, name, mime, content = file
            chunks += [
                (f'--{boundary}\r\nContent-Disposition: form-data; name="{field}"; filename="{name}"\r\n'
                 f'Content-Type: {mime}\r\n\r\n').encode(),
                content, f'\r\n--{boundary}--\r\n'.encode(),
            ]
            data = b"".join(chunks)
            headers["Content-Type"] = "multipart/form-data; boundary=" + boundary
        elif form is not None:
            data = urlencode(form, doseq=True).encode()
        elif payload is not None:
            data = json.dumps(payload).encode()
            headers["Content-Type"] = "application/json"
        if token:
            headers["Authorization"] = "Bearer " + token
        request = Request(self.base + path, data=data, headers=headers, method=verb)
        try:
            response = self.opener.open(request)
        except HTTPError as error:
            response = error
        with response:
            raw = response.read()
            assert response.code == status, (path, response.code, raw[:400])
            return raw, response.headers

    def sign_in(self, username, password):
        self.csrf = field(self.request("/login")[0], "_csrf")
        self.request("/login", status=303, form={
            "_csrf": self.csrf, "username": username, "password": password,
        })

    def post(self, path, form, **options):
        return self.request(path, form={"_csrf": self.csrf, **form}, **options)


def field(html, name):
    return re.search(rb'name="' + name.encode() + rb'" value="([^"]+)"', html)[1].decode()


def checked(test, message):
    assert test, message
    print("ok", message, flush=True)


def run(engine, tree, web, username, password):
    token = json.loads(engine.request("/auth/login", status=201, payload={
        "username": username, "password": password,
    })[0])["data"]["token"]

    def api(path, **options):
        return json.loads(engine.request(path, token=token, **options)[0])["data"]

    browser = Browser(web)
    browser.sign_in(username, password)
    library = api("/libraries")[0]
    library_id = library["id"]
    platform = api(f"/platforms?library_id={library_id}")[0]
    category = next(row for row in api(f"/categories?library_id={library_id}") if row["domain"] == "software")
    item_data = {"library_id": library_id, "platform_id": platform["id"], "category_id": category["id"]}
    existing = api("/items", status=201, payload=item_data | {
        "title": "Workflow example", "barcode": "90123456", "notes": "Before preview",
    })
    exact_catalog = api("/items", status=201, payload=item_data | {
        "title": "Z catalogue match", "catalog_number": "90123456",
    })
    text_match = api("/items", status=201, payload=item_data | {"title": "A 90123456 guide"})
    checked([row["id"] for row in api("/items?q=90123456&sort=relevance")] ==
            [existing["id"], exact_catalog["id"], text_match["id"]],
            "exact barcode and catalogue number matches precede title matches")
    checked(api("/items?q=90123456&sort=title")[0]["id"] == text_match["id"],
            "explicit alphabetical sorting remains available")
    search, _ = browser.request("/items?q=90123456")
    checked(0 <= search.find(b"Workflow example") < search.find(b"Z catalogue match") <
            search.find(b"A 90123456 guide"), "web search defaults to exact-code matches first")
    for temporary in (exact_catalog, text_match):
        engine.request(f"/items/{temporary['id']}", token=token, verb="DELETE", status=204)
    api(f"/items/{existing['id']}/images", status=201,
        file=("file", "cover.png", "image/png", PNG))
    csv = ("Title,Platform,Type,Barcode,Notes,Developer\n"
           f"Workflow example,{platform['slug']},{category['slug']},90123456,After preview,Unseen Studio\n").encode()
    html, _ = browser.post("/import", {"create_titles": "1"}, file=("csv", "workflow.csv", "text/csv", csv))
    checked(b"Duplicate matches" in html and b"After preview" in html and b"Before preview" in html,
            "import preview shows an editable match and field diff")
    checked(not any(row["name"] == "Unseen Studio" for row in api("/companies")),
            "import preview leaves related companies untouched")
    preview, _ = browser.post("/import/review", {
        "token": field(html, "token"), "match[2]": str(existing["id"]), "review_complete": "1",
    })
    checked(b"1 to update" in preview and b"After preview" in preview, "review converts the chosen match into an update")
    api(f"/items/{existing['id']}", verb="PATCH", payload={"notes": "Edited after review"})
    stale, _ = browser.post("/import/apply", {"token": field(preview, "token")})
    checked(b"Changed record 2" in stale and b"Edited after review" in stale
            and api(f"/items/{existing['id']}")["notes"] == "Edited after review",
            "a stale import preserves the newer value and shows the refreshed diff")
    token_for_stale = field(stale, "token")
    missing_ack, _ = browser.post("/import/apply", {"token": token_for_stale})
    checked(b"Review and acknowledge every changed record" in missing_ack, "stale rows require explicit acknowledgement")
    result, _ = browser.post("/import/apply", {"token": token_for_stale, "acknowledge[]": ["2"]})
    checked(b"Import complete" in result and api(f"/items/{existing['id']}")["notes"] == "After preview",
            "committing the reviewed CSV updates the chosen entry")

    browser.post("/items/filters", {"name": "Workflow items", "q": "Workflow"}, status=303)
    html, _ = browser.request("/items")
    key = field(html, "filter")
    browser.post("/items/filters", {"filter": key, "name": "Work in progress"}, status=303)
    browser.post("/items/filters", {"filter": key, "toggle_pin": "1"}, status=303)
    saved = json.loads(api("/prefs")[key])
    checked(saved["name"] == "Work in progress" and saved["pinned"] is True, "saved filter rename and pin persist")
    checked(b"data-copy-filter=" in browser.request("/items")[0], "saved filter provides a shareable link")

    cleanup = api("/items", status=201, payload=item_data | {
        "title": "Cleanup copy", "barcode": "90123456", "condition": "unknown",
    })
    api(f"/items/{cleanup['id']}/set-parts", verb="PATCH", payload={"parts": [{"label": "Manual", "present": False}]})
    for query in ["duplicate_barcode=1", "photos=none", "missing_parts=1", "condition=unknown"]:
        html, _ = browser.request("/items?" + query)
        checked(b"Cleanup copy" in html and b'aria-current="true"' in html,
                "collection cleanup view opens and matches " + query)
    checked({row["id"] for row in api("/items?duplicate_barcode=1")} == {existing["id"], cleanup["id"]},
            "duplicate-barcode cleanup excludes unrelated entries")
    health = api(f"/libraries/{library_id}/health")["counts"]
    checked(all(health[key] == len(api("/items?" + query)) for key, query in [
        ("duplicate_barcode", "duplicate_barcode=1"), ("missing_photos", "photos=none"),
        ("missing_parts", "missing_parts=1"), ("ungraded", "condition=unknown"),
    ]), "health counts agree with the cleanup views")
    health_page, _ = browser.request("/items/health")
    checked(b"Library health" in health_page and b"duplicate_barcode=1" in health_page
            and b"missing_parts=1" in health_page, "library health links each count to its cleanup view")
    review, _ = browser.request(f"/items/{existing['id']}/copy-links")
    checked(b"Cleanup copy" in review, "duplicate copies can be reviewed before linking")
    browser.post(f"/items/{existing['id']}/copy-links", {"item_ids[]": [cleanup["id"]]}, status=303)
    first, second = [api(f"/items/{item_id}") for item_id in (existing["id"], cleanup["id"])]
    checked(first["title_ref"]["id"] == second["title_ref"]["id"] and first["id"] != second["id"]
            and second["title"] == "Cleanup copy" and second["condition"] == cleanup["condition"]
            and len(api(f"/items/{existing['id']}/images")) == 1
            and api(f"/items/{cleanup['id']}/images") == [],
            "linking copies preserves their IDs, names, conditions, and separate photos")
    shared_title = first["title_ref"]["id"]
    compared, _ = browser.request(f"/titles/{shared_title}/copies")
    checked(b"Compare copies" in compared and b"Cleanup copy" in compared and b"Manual" in compared
            and b"Photo of Workflow example" in compared,
            "the comparison shows copies, checklist gaps, and real photos")
    unlink, _ = browser.request(f"/items/{cleanup['id']}/copy-unlink")
    browser.post(f"/items/{cleanup['id']}/copy-unlink", {"title_id": field(unlink, "title_id")}, status=303)
    unlinked = api(f"/items/{cleanup['id']}")
    checked(unlinked["title_ref"] is None and unlinked["condition"] == cleanup["condition"]
            and api(f"/items/{existing['id']}")["title_ref"]["id"] == shared_title,
            "unlinking preserves the copy and the other entry’s catalogue title")
    stale_unlink, _ = engine.request(f"/items/{cleanup['id']}/copy-unlink", token=token,
                                     status=409, payload={"title_id": shared_title})
    checked(json.loads(stale_unlink)["error"]["code"] == "conflict", "a stale unlink is refused")

    subprocess.run(["php", "bin/library-health.php"], cwd=tree, check=True)
    subprocess.run(["php", "bin/library-health.php"], cwd=tree, check=True)
    fixture = """define('APP_ROOT', getcwd()); require 'src/helpers.php'; require 'src/db.php';
        q("UPDATE library_health_snapshots SET snapshot_day = CURRENT_DATE - INTERVAL 10 DAY");"""
    subprocess.run(["php", "-r", fixture], cwd=tree, check=True)
    health_history = api(f"/libraries/{library_id}/health")["history"]
    checked(len(health_history) == 1 and health_history[0]["counts"]["missing_parts"] == 1,
            "daily snapshots are idempotent and available with health counts")
    _, headers = browser.request("/items/health/next?view=missing_parts", status=303)
    review_path = urlsplit(headers["Location"]).path
    review_item, _ = browser.request(review_path)
    checked(review_path == f"/items/{cleanup['id']}" and b"Next item" in review_item,
            "cleanup review opens a matching entry and keeps next-item navigation on the entry")
    api(f"/items/{cleanup['id']}/set-parts", verb="PATCH", payload={"parts": [{"label": "Manual", "present": True}]})
    history_page, _ = browser.request("/items/health")
    checked(b"-1 since snapshot" in history_page, "the health dashboard shows cleanup progress against a snapshot")
    _, headers = browser.request(f"/items/health/next?view=missing_parts&after={cleanup['id']}", status=303)
    checked(urlsplit(headers["Location"]).path == "/items/health", "cleanup review stops after the last matching entry")
    api(f"/items/{cleanup['id']}/set-parts", verb="PATCH", payload={"parts": [{"label": "Manual", "present": False}]})
    _, headers = browser.post("/items/bulk/jobs", {"missing_parts": "1"}, status=303)
    cleanup_job = headers["Location"]
    checked(b"Review 1 matching entries" in browser.request(cleanup_job)[0],
            "bulk review keeps the cleanup filter")
    browser.post(cleanup_job, {"action": "discard"}, status=303)

    shelf = api("/locations", status=201, payload={"library_id": library_id, "name": "Checked shelf"})
    inventory = "/locations/inventory"
    label_root = api("/meta")["catalogue_label_root"]
    key = hashlib.sha256(label_root.encode()).hexdigest()[:24]
    copy_label = f"RH1:{key}:i:{existing['id']}"
    shelf_label = f"RH1:{key}:l:{library_id}:{shelf['id']}"
    html, _ = browser.request(f"/items/{existing['id']}/label")
    checked(copy_label.encode() in html and f"Copy #{existing['id']}".encode() in html,
            "the printable copy label uses the shared native format")
    html, _ = browser.request(f"/labels?location={shelf['id']}")
    checked(shelf_label.encode() in html and b"Print selected labels" in html,
            "the printable shelf label includes its library and exact location")
    html, _ = browser.request(inventory + "?" + urlencode({"label": shelf_label}))
    checked(re.search(rb'value="' + str(shelf["id"]).encode() + rb'"\s+selected', html) is not None,
            "scanning a shelf label selects its location")
    shelf_url = inventory + "?" + urlencode({"library": library_id, "label": shelf_label})
    checked(b"data-web=" in browser.request(f"/labels?location={shelf['id']}")[0],
            "printed shelf labels offer a phone browser URL")
    scanner = Browser(web)
    scanner.request(shelf_url, status=303)
    login_page, _ = scanner.request("/login")
    scanner.csrf = field(login_page, "_csrf")
    _, headers = scanner.post("/login", {"username": username, "password": password}, status=303)
    checked(headers["Location"] == shelf_url, "signing in returns to the scanned shelf link")
    shelf_page, _ = scanner.request(shelf_url)
    checked(b"Quick add to this shelf" in shelf_page, "the scanned shelf offers Quick Add")
    quick, _ = scanner.request("/items/quick-add?" + urlencode({"location_id": shelf["id"]}))
    checked(re.search(rb'value="' + str(shelf["id"]).encode() + rb'"\s+selected[^>]*>\s*Checked shelf', quick) is not None,
            "Quick Add preselects the scanned shelf")
    browser.post(inventory, {"action": "start", "location_id": shelf["id"]}, status=303)
    html, _ = browser.request(inventory + "?q=90123456&mode=barcode")
    checked(b"Confirm Workflow example" in html, "a barcode finds the copy for shelf inventory")
    html, _ = browser.request(inventory + "?" + urlencode({"q": copy_label}))
    checked(b"Confirm Workflow example" in html and b"Confirm Cleanup copy" not in html,
            "scanning a QR identifies one copy even when its retail barcode is shared")
    other_label = copy_label.replace(key, "0" * 24)
    html, _ = browser.request(inventory + "?" + urlencode({"q": other_label}))
    checked(b"Confirm Workflow example" not in html, "foreign QR labels cannot select a local copy")

    browser.post(inventory, {"action": "confirm", "item_id": existing["id"]}, status=303)
    html, _ = browser.request(inventory)
    checked(b"Found somewhere unexpected (1)" in html and api(f"/items/{existing['id']}")["location"] is None,
            "confirming a found item records the discrepancy without moving it")
    inventory_device = Browser(web)
    inventory_device.sign_in(username, password)
    saved, _ = inventory_device.request(inventory)
    saved_link = re.search(rb'/locations/inventory\?inventory=([0-9]+)', saved)
    checked(saved_link is not None, "another browser session lists the saved inventory")
    resumed, _ = inventory_device.request(inventory + "?inventory=" + saved_link[1].decode())
    checked(b"Found somewhere unexpected (1)" in resumed, "resuming on another device restores the checklist")
    browser.post(inventory, {"action": "move", "item_id": existing["id"]}, status=303)
    html, _ = browser.request(inventory)
    checked(b"Confirmed (1)" in html and api(f"/items/{existing['id']}")["location"]["id"] == shelf["id"],
            "reviewing and applying the move updates the shelf checklist")
    browser.post(inventory, {"action": "finish"}, status=303)
    archived, _ = inventory_device.request(inventory + "?inventory=" + saved_link[1].decode())
    checked(b"Moved to this location" in archived and b"Finish inventory" not in archived,
            "finished inventory preserves the results without edit controls")

    hardware = {row["role"]: row["id"] for row in api(f"/categories?library_id={library_id}")
                if row.get("role") in ("machine", "peripheral")}
    machine = api("/items", status=201, payload=item_data | {
        "title": "Service test machine", "domain": "hardware", "category_id": hardware["machine"],
    })
    machine_path = f"/items/{machine['id']}"
    due = "2024-01-03"
    browser.post(machine_path + "/maintenance-reminder", {"due_on": due}, status=303)
    html, _ = browser.request("/maintenance-reminders")
    checked(b"Service test machine" in html and b"Overdue" in html,
            "the web reminder appears in the library due list")
    browser.post(machine_path + "/maintenance", {
        "kind": "service", "happened_on": due, "note": "Service finished", "completed_due_on": due,
    }, status=303)
    checked(b"Service test machine" not in browser.request("/maintenance-reminders")[0]
            and b"Service finished" in browser.request(machine_path)[0],
            "logging the work clears the reminder and saves the maintenance record")

    part = api("/items", status=201, payload=item_data | {
        "title": "Stored accelerator", "domain": "hardware", "category_id": hardware["peripheral"],
        "location_id": shelf["id"],
    })
    model = api("/hardware-models", status=201, payload=item_data | {
        "name": "Finder model", "category_id": hardware["machine"],
    })
    fixture = """define('APP_ROOT', getcwd()); require 'src/helpers.php'; require 'src/db.php';
        q("INSERT INTO item_compatibility (item_id, compatible_model_id) VALUES (?, ?)", [$argv[1], $argv[2]]);"""
    subprocess.run(["php", "-r", fixture, str(part["id"]), str(model["id"])], cwd=tree, check=True)
    html, _ = browser.request(f"/hardware-models/{model['id']}/parts")
    checked(b"Stored accelerator" in html and b"Checked shelf" in html,
            "the spare-parts finder renders compatible owned parts and their storage")

    browser.post(machine_path + "/maintenance-reminder", {"due_on": "2024-01-31", "repeat_months": "1"}, status=303)
    browser.post(machine_path + "/maintenance", {
        "kind": "service", "happened_on": "2024-01-31", "completed_due_on": "2024-01-31",
    }, status=303)
    checked(b"2024-02-29" in browser.request("/maintenance-reminders")[0],
            "completing scheduled work advances the recurring date")
    browser.post(f"/hardware-models/{model['id']}/parts/{part['id']}/evidence", {
        "kind": "tested", "note": "Requires revision B adapter", "reference_url": "https://example.invalid/adapter",
    }, status=303)
    html, _ = browser.request(f"/hardware-models/{model['id']}/parts")
    checked(b"Requires revision B adapter" in html and b"https://example.invalid/adapter" in html,
            "the finder shows the saved testing note and reference")

    editor_password = secrets.token_hex(20)
    editor = api("/admin/users", status=201, payload={
        "username": "workflow-editor", "password": editor_password, "email": "workflow-editor@example.invalid",
    })
    editor_browser = Browser(web)
    fixture = """define('APP_ROOT', getcwd()); require 'src/helpers.php'; require 'src/db.php';
        q("INSERT INTO library_members (library_id, user_id, access) VALUES (?, ?, 'editor')",
          [$argv[1], $argv[2]]);"""
    subprocess.run(["php", "-r", fixture, str(library_id), str(editor["id"])], cwd=tree, check=True)
    editor_browser.sign_in("workflow-editor", editor_password)

    other_library = api("/libraries", status=201, payload={"name": "Search archive", "with_structure": True})
    other_id = other_library["id"]
    other_category = next(row for row in api(f"/categories?library_id={other_id}") if row["domain"] == "software")
    archived = api("/items", status=201, payload=item_data | {
        "library_id": other_id, "category_id": other_category["id"], "title": "Workflow example archived",
    })
    reference = api("/titles", status=201, payload={
        "name": "Workflow example reference", "platform_id": platform["id"], "category_id": category["id"],
    })
    search_path = "/search?" + urlencode({"q": "Workflow example", "library": library["slug"]})
    grouped, _ = browser.request(search_path)
    current_html = grouped.split(b'id="search-current"', 1)[1].split(b"</section>", 1)[0]
    other_html = grouped.split(b'id="search-other"', 1)[1].split(b"</section>", 1)[0]
    titles_html = grouped.split(b'id="search-titles"', 1)[1].split(b"</section>", 1)[0]
    current_link = f"/items/{existing['id']}\"".encode()
    archived_link = f"/items/{archived['id']}\"".encode()
    checked(current_link in current_html and archived_link not in current_html
            and archived_link in other_html and current_link not in other_html and b"Search archive" in other_html
            and f"/titles/{reference['id']}\"".encode() in titles_html,
            "search separates the selected library, other readable libraries and catalogue titles")
    restricted, _ = editor_browser.request(search_path)
    checked(current_link in restricted and archived_link not in restricted and b"Search archive" not in restricted,
            "grouped search never exposes a private library to an account without access")
    hardware_search, _ = browser.request(search_path + "&domain=hardware")
    checked(current_link not in hardware_search and archived_link not in hardware_search
            and b'id="search-titles"' not in hardware_search,
            "search respects the active catalogue section")

    fields = {"title": "Photographed draft", "platform_id": str(platform["id"]), "category_id": str(category["id"])}
    _, headers = browser.post("/items/quick-add", fields | {"action": "draft"}, status=303,
                              file=("photo", "draft.png", "image/png", PNG))
    draft_path = headers["Location"]
    if "draft=" not in draft_path:
        error_html, _ = browser.request(draft_path)
        raise AssertionError("Could not save draft: " + error_html.decode(errors="replace").split("role=\"alert\"")[-1][:500])
    second_device = Browser(web)
    second_device.sign_in(username, password)
    draft_html, _ = second_device.request(draft_path)
    draft_id = field(draft_html, "draft_id")
    editor_browser.request(f"/items/quick-add/thumbnail/{draft_id}", status=404)
    checked(b"Photographed draft" not in editor_browser.request("/items/quick-add")[0],
            "another library editor cannot list or open the owner's private drafts")
    thumbnail, headers = second_device.request(f"/items/quick-add/thumbnail/{draft_id}")
    checked(b"Photographed draft" in draft_html and thumbnail.startswith(b"\xff\xd8")
            and headers["Content-Type"] == "image/jpeg", "a second session can open a draft and load its private thumbnail")
    revision = field(draft_html, "revision")
    browser.post("/items/quick-add", fields | {
        "draft_id": draft_id, "revision": revision, "title": "Renamed from another device", "action": "draft",
    }, status=303)
    _, headers = second_device.post("/items/quick-add", fields | {
        "draft_id": draft_id, "revision": revision, "action": "publish",
    }, status=303)
    checked("draft=" in headers["Location"], "an out-of-date device cannot overwrite or publish a newer draft")
    draft_html, _ = second_device.request(draft_path)
    _, headers = second_device.post("/items/quick-add", fields | {
        "draft_id": draft_id, "revision": field(draft_html, "revision"), "action": "publish",
    }, status=303)
    item_path = urlsplit(headers["Location"]).path
    checked(item_path.rsplit("/", 1)[-1].isdigit() and len(api(item_path + "/images")) == 1,
            "publishing from a second session creates an item with its photo")

    for name in ["queue-1.png", "queue-2.png"]:
        _, headers = browser.post("/items/quick-add?capture=1", {"action": "capture"}, status=303,
                                  file=("photo", name, "image/png", PNG))
        checked("capture=1" in headers["Location"] and "draft=" not in headers["Location"],
                "saving a capture returns to the camera queue")
    capture = {"capture_key": "11111111-2222-4333-8444-555555555555",
               "capture_library": str(library_id), "capture_user": str(api("/auth/me")["user"]["id"])}
    file = ("photo", "retry.png", "image/png", PNG)
    first_capture, _ = browser.post("/items/quick-add/capture", capture, status=201, file=file)
    replayed_capture, _ = second_device.post("/items/quick-add/capture", capture, status=201, file=file)
    checked(json.loads(first_capture)["draft_id"] == json.loads(replayed_capture)["draft_id"],
            "a capture replay after a lost response returns the existing draft")
    second_device.post("/items/quick-add/capture", capture, status=409, file=("photo", "different.png", "image/png", PNG))
    checked(len(api(f"/item-drafts?library_id={library_id}")) == 3,
            "retries with the same key never create a second draft")
    queue, _ = second_device.request("/items/quick-add?capture=1")
    checked(queue.count(b"Needs title, platform, category") == 3 and queue.count(b"Untitled draft") == 3,
            "captured photos appear as separate incomplete drafts on a second device")

    for index in range(25):
        api("/items", status=201, payload=item_data | {"title": f"Workflow batch {index:02}"})
    _, headers = browser.post("/items/bulk/jobs", {"q": "Workflow"}, status=303)
    job_path = headers["Location"]
    job_html, _ = browser.request(job_path)
    checked(b"Review 26 matching entries" in job_html, "bulk preview includes matches beyond the first page")
    browser.post(job_path, {"condition": "good", "tags": "Reviewed"}, status=303)
    queued, _ = browser.request(job_path)
    checked(b"Bulk edit queued" in queued, "confirmed bulk edit queues work without applying it inline")
    fixture = """define('APP_ROOT', getcwd()); require 'src/helpers.php'; require 'src/db.php';
        q("UPDATE item_bulk_jobs SET queued_at = NOW() - INTERVAL 6 MINUTE WHERE state = 'queued'");"""
    subprocess.run(["php", "-r", fixture], cwd=tree, check=True)
    history, _ = browser.request("/items/bulk/jobs")
    checked(b"Queue stalled" in history and b"6 min" in history, "admins see stale worker and oldest job age")
    history, _ = editor_browser.request("/items/bulk/jobs")
    checked(b"Queue stalled" not in history, "worker diagnostics are restricted to instance admins")
    subprocess.run(["php", "bin/bulk-edits.php"], cwd=tree, check=True)
    history, _ = browser.request("/items/bulk/jobs")
    checked(b"Bulk worker" in history and b"Healthy" in history, "successful worker run refreshes heartbeat")
    job_csv, _ = browser.request(job_path + "/results.csv")
    checked(job_csv.count(b"Updated") == 26 and "Reviewed" in api(f"/items/{existing['id']}")["tags"],
            "worker executes the reviewed snapshot and exports one result per item")

    _, headers = editor_browser.post("/items/bulk/jobs", {"q": "Workflow"}, status=303)
    editor_job = headers["Location"]
    checked("/items/bulk/jobs/" in editor_job, "editor can review matching entries before access is revoked")
    editor_browser.post(editor_job, {"condition": "poor"}, status=303)
    fixture = """define('APP_ROOT', getcwd()); require 'src/helpers.php'; require 'src/db.php';
        q("DELETE FROM library_members WHERE library_id = ? AND user_id = ?", [$argv[1], $argv[2]]);"""
    subprocess.run(["php", "-r", fixture, str(library_id), str(editor["id"])], cwd=tree, check=True)
    subprocess.run(["php", "bin/bulk-edits.php"], cwd=tree, check=True)
    editor_csv, _ = editor_browser.request(editor_job + "/results.csv")
    checked(b"write access was lost" in editor_csv and b"Updated" not in editor_csv,
            "the worker rechecks permissions after review and skips items when access is revoked")


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--engine", required=True)
    parser.add_argument("--engine-tree", required=True, type=Path)
    parser.add_argument("--username", required=True)
    args = parser.parse_args()
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        port = sock.getsockname()[1]
    address = f"127.0.0.1:{port}"
    with tempfile.TemporaryDirectory(prefix="retrohive-web-test-") as directory:
        with tempfile.TemporaryFile() as logs:
            server = subprocess.Popen(
                ["php", "-d", f"session.save_path={directory}", "-S", address, "-t", "public", "public/index.php"],
                cwd=ROOT, env={**os.environ, "APP_BASE_PATH": "", "CORE_ENGINE_URL": args.engine},
                stdout=logs, stderr=logs,
            )
            web = f"http://{address}"
            try:
                for _ in range(100):
                    try:
                        Browser(web).request("/assets/css/app.css")
                        break
                    except URLError:
                        time.sleep(0.05)
                run(Browser(args.engine), args.engine_tree, web, args.username, os.environ["RETROHIVE_FIXTURE_PASSWORD"])
            except Exception:
                logs.seek(0)
                print(logs.read().decode(errors="replace")[-5000:])
                raise
            finally:
                server.terminate()
                server.wait(timeout=10)


if __name__ == "__main__":
    main()

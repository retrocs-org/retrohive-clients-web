.PHONY: serve lint test test-live help

# The URL a running core engine answers on. Override on the command line:
#   make serve CORE_ENGINE_URL=https://retro.example.se/api/v1
CORE_ENGINE_URL ?= http://127.0.0.1/api/v1
CORE_ENGINE_UPLOADS_URL ?= http://127.0.0.1/uploads

help:
	@echo "make serve   run on 127.0.0.1:8075 against \$$CORE_ENGINE_URL"
	@echo "make lint    php -l on every file"
	@echo "make release build a verified release into dist/ - see RELEASING.md"
	@echo "make test    PHP lint and local HTTP regression checks"
	@echo "make test-live    run workflows against a disposable Core Engine database"

serve:
	CORE_ENGINE_URL="$(CORE_ENGINE_URL)" CORE_ENGINE_UPLOADS_URL="$(CORE_ENGINE_UPLOADS_URL)" \
		php -S 127.0.0.1:8075 -t public public/index.php

lint:
	@fail=0; \
	for f in $$(find . -name '*.php' -not -path './.git/*' -not -path './dist/*'); do \
		php -l "$$f" > /dev/null || fail=1; \
	done; \
	[ "$$fail" -eq 0 ] && echo "all PHP parses" || (echo "some PHP does not parse" && exit 1)

test: lint
	php tests/smoke.php

CORE_ENGINE_DIR ?= ../retrohive-core

test-live:
	$(PYTHON) "$(CORE_ENGINE_DIR)/tests/api/run.py" --web "$(CURDIR)"

include tools/release.mk

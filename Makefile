IMAGE ?= parallel-process-runner:local
DOCKER_RUN = docker run --rm -v "$(CURDIR):/app" -w /app $(IMAGE)
SAFE_DIR_CMD = git config --global --add safe.directory /app

.PHONY: build install test shell ci-test

build:
	docker build -t $(IMAGE) .

install:
	$(DOCKER_RUN) sh -lc '$(SAFE_DIR_CMD) && composer install'

test:
	$(DOCKER_RUN) sh -lc '$(SAFE_DIR_CMD) && composer test'

shell:
	docker run --rm -it -v "$(CURDIR):/app" -w /app $(IMAGE) bash

ci-test:
	$(DOCKER_RUN) sh -lc '$(SAFE_DIR_CMD) && composer install --no-interaction --prefer-dist'
	$(DOCKER_RUN) sh -lc '$(SAFE_DIR_CMD) && composer test --no-interaction'

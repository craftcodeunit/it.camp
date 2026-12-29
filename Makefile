.PHONY: up up-force list down all
.DEFAULT_GOAL := up

# The server owns this address. The same tree exists locally, so the path
# and the prod compose files are not enough to tell the machines apart.
PROD_IP := 84.243.180.127

# ITCAMP_ENV=local or ITCAMP_ENV=prod skips the address check.
ENV := $(or $(ITCAMP_ENV),$(shell if ip -4 -o addr show 2>/dev/null | grep -F -q '$(PROD_IP)'; then echo prod; else echo local; fi))

ifeq ($(ENV),prod)
PROXY_FILES := -f it.camp.proxy/docker-compose.yml -f it.camp.proxy/docker-compose.prod.yml
CRM_FILES := -f crm.it.camp/docker-compose.yml -f crm.it.camp/docker-compose.prod.yml
DRIFTWOOD_FILES := -f driftwood.it.camp/docker-compose.yml -f driftwood.it.camp/docker-compose.prod.yml
endif

up up-force:
	@echo "it.camp: $(ENV)$(if $(filter up-force,$@), host)"
	docker compose --project-directory it.camp.proxy $(PROXY_FILES) up -d
	docker compose --project-directory it.camp up -d
	$(if $(filter up-force,$@),docker buildx build --allow=network.host --network=host --load -f crm.it.camp/backend/Dockerfile -t crmitcamp-backend crm.it.camp)
	docker compose --project-directory crm.it.camp $(CRM_FILES) up -d $(if $(filter up-force,$@),,--build)
	$(if $(filter up-force,$@),docker buildx build --allow=network.host --network=host --load -f driftwood.it.camp/backend/Dockerfile -t driftwooditcamp-backend driftwood.it.camp)
	docker compose --project-directory driftwood.it.camp $(DRIFTWOOD_FILES) up -d $(if $(filter up-force,$@),,--build)

list:
	docker ps --format "table {{.Names}}\t{{.Ports}}" | sort

down:
	docker compose --project-directory driftwood.it.camp stop
	docker compose --project-directory crm.it.camp stop
	docker compose --project-directory it.camp stop
	docker compose --project-directory it.camp.proxy stop

all:
	docker ps -q | xargs -r docker stop

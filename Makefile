.PHONY: run
run: serve

.PHONY: serve
serve: rebase force clearcache
	symfony server:start -d --no-tls

.PHONY: rebase
rebase:
	git pull --rebase upstream develop

.PHONY: force
force:
	php bin/console d:s:u -f

.PHONY: clearcache
clearcache:
	php bin/console c:c

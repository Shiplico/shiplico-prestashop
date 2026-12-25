.PHONY: zip test

# PrestaShop needs a folder with the name of the module.
zip:
	git archive --prefix=shiplico/ --output=shiplico.zip HEAD

# For example: make test VERSION=8.2
VERSION ?= 9.0
test:
	tests/run.sh $(VERSION)

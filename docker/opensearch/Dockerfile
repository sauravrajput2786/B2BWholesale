ARG OPENSEARCH_VERSION=2.19.6

FROM opensearchproject/opensearch:${OPENSEARCH_VERSION}

RUN bin/opensearch-plugin install --batch analysis-icu \
    && bin/opensearch-plugin install --batch analysis-phonetic

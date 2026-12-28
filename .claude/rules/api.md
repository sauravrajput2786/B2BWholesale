---
paths:
  - "app/code/**/*.graphqls"
  - "app/code/**/etc/webapi.xml"
  - "app/code/**/Resolver/**/*.php"
---
# API rules

- GraphQL: `ResolverInterface` or `BatchResolverInterface`; batch to avoid N+1.
- Check authorization in resolvers (`GraphQlAuthorizationException`).
- REST: service contract interfaces plus `webapi.xml`.
- Every route needs an ACL resource; no `anonymous` unless required.

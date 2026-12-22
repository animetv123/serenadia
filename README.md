# Serenadia

Serenadia is a bilingual (Persian/English) editorial anime news and announcements platform. The project is being developed in phases: complete the product design and prototype first, implement V1 functionality second, and integrate with WordPress only after those phases are reviewed.

## Live design prototype

[Open Serenadia preview](https://animetv123.github.io/serenadia/)

The GitHub Pages preview in `/docs` is a frontend prototype. It does not yet provide production authentication, persistent data, or backend-powered interactions.

## Product documentation

- [V1 Product Roadmap](docs/PRODUCT-ROADMAP.md)
- [V1 Screen and Interaction Design](docs/DESIGN-SPEC.md)

## Repository structure

- `docs/` — GitHub Pages visual prototype and product/design documentation.
- `wp-content/themes/serenadia/` — early WordPress theme starter; not the current integration target.
- `wp-content/plugins/serenadia-core/` — early WordPress plugin starter; not production-ready.

## Agreed delivery order

1. Complete and review all V1 screens and responsive behavior in the prototype.
2. Implement V1 authentication, editorial publishing, search, notifications, engagement, profiles, and moderation.
3. Integrate/package the completed application as a WordPress theme and core plugin, test on staging, and only then consider production deployment.

## Product principles

- Editorial publishing is restricted to the Serenadia team.
- Each published post contains required English and Persian content.
- English is the default language.
- Chronological newest-first feed; no recommendation algorithm.
- Monochrome black, white, and gray design system only.
- Keep the current production WordPress site untouched throughout development.

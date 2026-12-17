# Runtime Twig overrides

This directory is a runtime override path configured in `config/packages/twig.yaml`.
Keep it present in clean checkouts so Twig can resolve the configured filesystem path. Site-specific template overrides may be placed here at deployment time; do not put secrets or user-uploaded content in this directory.

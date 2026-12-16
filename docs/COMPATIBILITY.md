# Compatibility boundaries

LiveLMS is an independent product and does not depend on a Chamilo upstream repository. A small set of historical identifiers remains deliberately at external data or protocol boundaries. They are compatibility contracts, not product branding or repository dependencies.

## Identifiers retained intentionally

- **Moodle course archives:** the `CHAMILO2` marker and `chamilo/` sidecar directory are retained where needed to read and write existing Moodle backup packages. Change only with a dual-reader migration and fixtures from real archive versions.
- **Certificate signatures:** `CHAMILO-CERT-V1` is a cryptographic domain-separation prefix used by previously issued credentials. Keep its verifier so existing certificates remain verifiable. A future LiveLMS signature format must use a new versioned prefix and verify both formats during migration.
- **Xapian indexes:** the historical `XTchamilo` metadata field remains part of the existing index schema. Rename only alongside an index rebuild or dual-field transition.
- **Mobile notifications:** `ic_stat_chamilo` is retained as a notification icon identifier for clients that still request it. Replace it only when the corresponding LiveLMS mobile asset and client release are available.
- **Third-party notices:** historical copyright, attribution, and third-party license files are preserved. Product rebranding does not transfer or erase third-party authorship.

## Rule for future changes

Do not remove one of these identifiers based only on a text search. First identify its producer and consumers, add compatibility fixtures, define a migration or version transition, and test old and new data. New UI, logs, settings, APIs, package names, namespaces, and documentation must use LiveLMS terminology.

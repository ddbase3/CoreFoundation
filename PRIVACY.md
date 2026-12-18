# Privacy and data handling: CoreFoundation

CoreFoundation contains PHP contracts and data types. It does not register a storage backend, network transport or independent background task. DTO and model instances may hold user or personal data when populated by consuming applications; handling, storage, retention and deletion are determined by the active owning implementation and host.

This document does not assert legal compliance for deployments. See the consuming implementations' verified `PRIVACY.md` and the repository privacy requirements.

The logger contract permits existing record identities in scoped log results for stable presentation. CoreFoundation does not itself persist, retrieve or transmit log records.

## Fixed settings definition contract

The shared availability helper evaluates static technical names and booleans. It does not collect personal data, resolve credentials, persist records or contact external recipients. Domain owners continue to govern actual configuration and data processing.

Native user subject references contain the authority and native user ID. Login changes do not change the subject. These contracts do not themselves persist personal identifiers. Native host account deletion must coordinate erasure with installed data owners before releasing an ID for reuse.

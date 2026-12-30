# Privacy and data handling: CoreFoundation

CoreFoundation contains PHP contracts and data types. It does not register a storage backend, network transport or independent background task. DTO and model instances may hold user or personal data when populated by consuming applications; handling, storage, retention and deletion are determined by the active owning implementation and host.

This document does not assert legal compliance for deployments. See the consuming implementations' verified `PRIVACY.md` and the repository privacy requirements.

The logger contract permits existing record identities in scoped log results for stable presentation. CoreFoundation does not itself persist, retrieve or transmit log records.

## Fixed settings definition contract

The shared availability helper evaluates static technical names and booleans. It does not collect personal data, resolve credentials, persist records or contact external recipients. Domain owners continue to govern actual configuration and data processing.

Native user subject references contain the authority and native user ID. Login changes do not change the subject. These contracts do not themselves persist personal identifiers. Native host account deletion must coordinate erasure with installed data owners before releasing an ID for reuse.

## Module and privacy contracts

The module lifecycle status and plan DTOs carry technical module identities and non-personal evidence only. Privacy DTOs may carry the exact native user ID or opaque external subject reference, originating actor, subject-scoped request parameters, processing information, owner results and opaque artifact references. Only neutral in-memory PHP contracts/types live here; they introduce no persistence, transmission, job, export allocation or recipient. Consuming owners determine authorized access, minimization, retention, actual operation execution and the protected lifetime of files and streams. A DTO or static provider declaration is not evidence of compliance. See docs/privacy-contracts.md.

## ClassMap interface discovery

The existing local classmap cache additionally contains technical interface names without implementations. No PHPDoc, user data, credentials, new storage or external recipients are introduced. Existing cache access, retention and deletion rules remain applicable.

Classmap cache publication applies the process umask before atomic replacement. Access is additionally restricted by the deployment artifact directory permissions.

## Mailing integration

The shared schema validator and policy resolver validate settings in memory. Policies may use their existing StateStore markers. No new recipients, transfer, storage or retention.

The calendar policy base reads and writes only the existing per-job/instance operational completion timestamp and evaluates configured calendar fields in memory. It introduces no additional data store, personal-data processing, recipients, external transfers or retention period. The runtime operator retains and protects policy state with the existing StateStore retention and access controls.

The IAudienceCatalog API specifies read-only evaluation of logical group criteria
for a trusted subject. The Foundation introduces no identity lookup, persistence,
transfer, or new recipient; those responsibilities remain with the configured host
and Core implementation.

## Tree definitions

The neutral `NestedSetDefinition` and `INestedSetService` contract store no
personal data. Implementations and domain plugins control the actual
transactional data operations, access rights and retention requirements.


### Complete diagnostic findings

Source diagnostics retain all categorized findings in the diagnostic result, and the full diagnostic message. Only the ClientStack presentation preview is shortened; the JSON report retains the complete message. Findings must exclude personal data, secrets and sensitive content. The authorized diagnostics response and user-initiated JSON clipboard export include these findings; no new persistent storage or external recipient is introduced.

## Connection and session lifecycle

The scope contracts add no stores or recipients. The existing native session base retains the established identifier and a host-provided identity binding in the current request only to reject a changed identity on reopening. Existing session data remains in its configured handler. A closed session is not an authorization decision; the host must continue to enforce identity and authorization independently. Retention and deletion remain with the configured implementation.

## Account lifecycle contracts

These optional contracts carry account identity, contact address and transient secrets to the native owner and configured sender. They add no storage or recipient by themselves.

## Account approval administration

The pending-account contract projects only verified pending account IDs, login names, full names, email addresses and verification timestamps. The bounded query and matching count require current native administration authority. No additional persistence is introduced.

## Optional native login guard

The guard contract introduces no storage or additional processing by itself. The application owning native accounts chooses its implementation.

## Optional session persistence

The optional session capability defines browser cookie expiry only. Implementations
must document session storage, retention, revocation and security; the Foundation
does not store or transmit credentials or session tokens itself.

## Optional service resolution

A required nullable constructor slot only resolves an already registered
service or null. It does not create user data, persist a capability registry,
grant authorization or introduce a new recipient, transfer or retention rule.

## Internal request identity

A trusted installation sends the authenticated login, a timestamp, nonce and
signature over the existing protected HTTP transport. Neither a password nor
masterpass is sent. The shared contracts store nothing; the receiving Core
implementation owns replay prevention. Cross-host account authority is valid
only for the same native user directory. Use verified HTTPS and limit access
to the installation masterpass.

## Native account switching and creation

The contract defines only the original and current native session identities and an expiry. It adds no storage or independent authentication credentials.

## Source-based composition

Operational module lifecycle contracts are deprecated; no standalone Core implementation invokes owner cleanup or resets migration evidence. Historical status DTOs remain technical read-only evidence. The contracts still introduce no new store, data recipient or transmission.

The reserved local CLI identifier is not transmitted as a native account
login. An actorless internal call still carries signed request metadata
and the existing nonce; a receiver must enforce its own operation access
rules. No new recipients, storage, permissions, or retention were added.

## Interactive login session metadata

The neutral InteractiveLoginSession helper retains only the exact submitted login, opaque central handle, current form step, absolute expiry and opt-in remember preference in the existing server-side PHP session. It does not retain the password, TOTP or recovery code. A successful completion consumes the pending metadata; cleared, cancelled and expired local entries are discarded. Abandoned session files remain subject to the host session garbage collection and backups. It exports only presentation booleans. Actual native password proof storage and HTTPS processing are owned by the composed runtime.

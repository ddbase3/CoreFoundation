# CoreFoundation

CoreFoundation owns the contracts, models, DTOs, exceptions, shared abstract classes and neutral helpers formerly shipped within the BASE3 Framework source tree. Its PHP namespace is `Base3\CoreFoundation`.

This module must never depend on `Core`. All concrete runtime bindings are provided by `Core` or by host/project plugins.

The module ID, PHP namespace and runtime technical names are separate identities. Consumers should use the Foundation interfaces for dependency injection.

`ILogger::getLogs()` permits an optional stable `id` (string or integer) for each record, unique within its scope. Loggers that cannot provide a stable identity omit it; consumers must not invent identities from positions or assume every backend exposes one. The method signature and existing fields remain unchanged.

## Fixed settings definitions

`Settings\Api\IFixedSettingsDefinition` and `Settings\Base\AbstractFixedSettingsDefinition` provide the shared discovery and default-availability contract. The base returns `true`. `Settings\FixedSettingsDefinitionAvailability` evaluates a single static `array<string,bool>` of exact definition `getName()` values. Explicit values win, absent names use definition defaults. The existing container owns registration and `NOOVERWRITE`; the helper never writes to the container. Domain configuration owners still own identities, effective settings and storage. No ClassMap filtering or settings persistence is performed here.

## Native identity in authorization

A user-kind `SubjectReference` carries the exact native `User::$id` within its authority, not a login. An explicit subject identifies the account whose permission is being evaluated; it does not change the calling process's authenticated actor. The host owns identity resolution and authorization. Native IDs stay stable across login changes, and a host may reuse an ID only after completing the previous account's deletion, including account-owned plugin data and credentials.

## Module lifecycle and privacy

The Module subsystem provides dependency analysis and read-only historical status. Former operational module lifecycle interfaces are deprecated and are no longer invoked by standalone Core. The retained declarations support reading historical evidence and previously compiled plugin source. Privacy defines the common provider/workflow contracts, subject and result types; see [privacy contracts](docs/privacy-contracts.md). Request persistence belongs to PrivacyDesk, not CoreFoundation.

## ClassMap interface discovery

`IClassMap::getInterfaces()` lists unique interface names in the existing scan scope, including declarations without implementations. `getClassesByInterface()` returns indexed concrete class names without constructing instances. Neither method resolves container assignments. Existing module selection and Composer scope remain unchanged. Refresh the classmap with `generate(true)` after source changes. The XRM cache identity is advanced for the extended index.

Cache files are published atomically with ordinary file creation permissions (0666 masked by the process umask). The deployment must provide a private artifact directory and a compatible umask for its CLI and web users.

The shared `Worker/Base/AbstractCalendarJobPolicy` builds typed calendar schemas and evaluates and records successful local calendar-date runs via the existing `IStateStore` contract. Concrete policy classes remain in Core. The existing policy resolver uses a declared schema title for display when provided.

The IAudienceCatalog contract describes logical audience membership for a supplied
trusted host subject, independent of the current request actor. Core registers the
default shared implementation. This API never grants native permissions.

## Neutral nested-set contract

`Tree/Api/INestedSetService` defines atomic insert, move, deleteSubtree and
rebuild operations. `Tree/Dto/NestedSetDefinition` validates code-owned SQL
identifiers for a specific domain tree scope. Implementation and database
locking live in Core, not in this Foundation. The contract stores nothing
and does not authorize requests. Test:
`php plugin/CoreFoundation/test/Tree/NestedSetDefinitionSmoke.php`.


### Complete diagnostic findings

Source diagnostics retain all categorized findings in the diagnostic result, and the full diagnostic message. Only the ClientStack presentation preview is shortened; the JSON report retains the complete message. Findings must exclude personal data, secrets and sensitive content. The authorized diagnostics response and user-initiated JSON clipboard export include these findings; no new persistent storage or external recipient is introduced.

## Database and session lifecycle contracts

`IDatabase::withConnectionScope(callable $work): mixed` pins a physical database connection for connection-local state. Nested scopes reuse the connection. An uncertain statement is not replayed; a lost connection may be replaced before new work only outside a scope or transaction. `AbstractDatabase` rejects unsupported scopes; drivers may use `runConnectionScope()` once they actually enforce pinning. `connected()` reports an established connection not known lost, not a guarantee of server reachability.

`ISession::release(): bool` saves and unlocks the existing session; `ISession::withSession(callable $work): mixed` executes a short synchronous read/modify/write operation under the same session lock. It releases a lock it acquired, including on callback failure; it is not a rollback mechanism. `getId()` identifies the established session even while released, but never proves login or authorization. An invalid resume is rejected. Native adapters may use the existing `AbstractSession::startNativeSession()` and override `resumeIdentityBinding()` with the host's actual authentication identity. External implementations and test doubles must conform before the contracts are deployed.

## Optional account lifecycle

IAccountLifecycleService and IAccountNotificationSender are optional contracts for native account owners. IUsermanager and host adapter signatures are unchanged. Only the authoritative exact identity lookup may add the opaque credentialRevision to User; no bulk credential data.

## Account approval administration

The pending-account contract projects only verified pending account IDs, login names, full names, email addresses and verification timestamps. The bounded query and matching count require current native administration authority. No additional persistence is introduced.

## Optional native login guard

IAccountLoginGuard defines attempt reservation, read-only post-password factor requirement discovery and factor verification. Existing IAuthentication and IUsermanager signatures remain unchanged. IAccountLifecycleService documentation reflects mode 0 visitor registration and mode 1 approval. Embedded host implementations do not need an AccountSecurity binding.

## Optional native session persistence

`IPersistentSession` extends the existing `ISession` contract for standalone
sessions that support a configurable remembered-login cookie. Hosts that manage
their own sessions are unchanged. The capability neither authenticates an
identity nor defines a separate token or session store.

## Required nullable constructor dependency

A classmap constructor parameter such as ?IService $service without an
explicit default receives the registered service when present or null when
absent. It is never silently replaced by a dynamic mock. Explicit defaults
(such as ?IService $service = null) retain their original precedence, and
explicit constructor overrides retain theirs. This allows discoverable
components to represent genuinely unavailable optional capabilities.

## Internal Microservice signatures

The existing User, Time, Token, Hash and optional Auth headers now sign the
HTTP method, authority, original path/query, content type, exact body digest,
timestamp, nonce and exact URL-encoded actor with HMAC-SHA256. The old SHA-1
format is rejected; coordinate all internal Microservice senders and receivers.
ISelectedAuthentication exposes the accepted participant of the existing
accesscontrol. IReplayTokenStore extends (does not change) IToken.

## Native account switching and creation

Optional IAccountSwitchSession exposes the canonical authenticated browser session for a verified native-account switch and return. It is not a new identity provider or authorization authority.

### Reserved CLI identity (5.1.17)

The existing connector distinguishes the installation-local identity
`internal` from a native host account login. A CLI call signs the same
request without the optional Auth header, exactly as INTERNALONLY does.
The complete HMAC signature and nonce remain mandatory; the receiving
authenticator does not authenticate a native actor in the absence of Auth.
The change does not grant service access or authorize an anonymous user.
The strict signature helper continues rejecting an explicit internal login.

## Interactive native login continuation

IAccountLoginGuard gains requiresFactorAfterPassword(): true for an enrolled factor, false for none, null for a stale or invalid verified account. The same guard still owns actual verification and consumption. InteractiveLoginSession consolidates existing local form CSRF, opaque pending-handle bookkeeping, strict provider-result handling and the one-request remember preference. It is not an authentication participant and does not establish an identity by itself. IAuthentication::login() retains its signature; a continuation returned by the explicit provider is never returned as a local authenticated identity.

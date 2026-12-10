# Changelog

All notable changes to the Hryvinskyi_Csp module will be documented in this file.

## [2.2.0] - 2026-12-10

### Changed
- The report limit counts by the visitor's address `Hryvinskyi\ClientAddress\Api\ClientAddressInterface` answers:
  the value of the request header the store names as trusted (**Stores > Configuration > General > Web > Visitor
  Address**) while it holds exactly one address, else the address Magento resolves. Before, it was always the address
  Magento resolves, which with the stock configuration takes the first entry of `X-Forwarded-For`, an entry the
  client writes, so a client could take a new allowance with each report.
- Requires `hryvinskyi/magento2-client-address` ^1.1.

## [2.1.0] - 2026-11-30

### Changed
- Report limits count through the shared `hryvinskyi/magento2-rate-limit` package.
- A cache failure of the report limit is now logged once for each bucket in the process, to the default log and not
  to the Csp log.

## [2.0.4] - 2026-11-18

### Fixed
- In single-store mode a whitelist entry can be added from the admin form again. Magento hides the store view picker
  in that mode, so the form sent no store views and the save was refused with "Choose the store views the entry
  applies to, or All Store Views." A new entry saved without store views now applies to all store views; an existing
  entry keeps the store views it has ([#14](https://github.com/hryvinskyi/magento2-csp/issues/14)).

## [2.0.3] - 2026-11-11

### Fixed
- The report and report group grids' row actions Convert to Whitelist, Skip and Deny ask for confirmation and
  are sent as POST. Without a confirm the grid rendered them as plain links, so the browser sent a GET that the
  POST-only controllers refused with a 404 ([#12](https://github.com/hryvinskyi/magento2-csp/issues/12)).
- The convert confirmations, row and mass action, say that a group which becomes allowed is removed together with
  its reports.

## [2.0.2] - 2026-11-07

### Changed
- Allows `hryvinskyi/magento2-base` 3.

## [2.0.1] - 2026-10-16

### Added
- Magento 2.4.9 and PHP 8.5 support: `php` allows 8.5 and `symfony/console` allows 7.x, which 2.4.9 requires
  ([#8](https://github.com/hryvinskyi/magento2-csp/issues/8)).

### Changed
- Admin messages and the report status label are escaped through `escapeHtmlAttr($text, false)`, the same
  `htmlspecialchars()` call as `escapeHtml()` for a string, typed `string` on every Magento version.

## [2.0.0] - 2026-10-16

A major release: header optimisation and splitting no longer change what the policy allows (verified against an
independent CSP3 evaluator in the test suite), the admin is protected by ACL and POST-only actions, and violation
reports are accepted only from the store's own pages.

### Security
- Admin actions require their own ACL resources (1.x defined none, so every admin user could use every action);
  every state change is a POST; grid confirmation texts are escaped.
- Whitelist entries are validated on every save and import: no keywords, `*`, whitespace, quotes, commas, semicolons
  or control characters can reach a header; internationalised hosts are stored in punycode.
- Report conversion refuses inline code, eval, `*`, `https:` and `data:`/`blob:`/`filesystem:` in directives that
  load code.
- Violation reports: POST only, size-limited, rate-limited per client (IPv6 per /64 network), query strings and
  fragments removed, extension-injected resources ignored. Reports that name a page outside the receiving store view
  or the admin are dropped; the page address is what the client claims, so this screens out honest reports from other
  sites, not forged ones.
- Reports whose blocked URL has a wildcard or a character not allowed in a host name are dropped instead of grouped.
- Admin messages that quote report values or database errors are HTML-escaped.
- The report grids' data and CSV export require the *Violation Reports* permission, the whitelist grid's the
  *Whitelist* permission.
- XML import never resolves external entities.

### Fixed
- Header splitting put `default-src` into every part, which made each part restrict what the others allowed. Parts now
  keep related directives together and together allow exactly what the single header allows; when that is impossible
  the header is sent whole and the admin is told.
- Default-src consolidation and scheme/path stripping could widen the policy (e.g. move `'unsafe-eval'` into
  `default-src`, or allow `http://` on HTTP pages). They are replaced by steps that never change what the policy allows.
- `*` no longer counts as covering `wss:`, `data:` or other non-web schemes; a wildcard no longer covers hosts with a
  different port or outside its path.
- Policies added from templates were written into a global cache and leaked into every page. They now apply to the
  page that rendered them (core keeps them with cached block HTML).
- Store-scoped settings were read in the default scope.
- Report URIs were forced to the default store for every store view and for the admin.
- Two store views on one host recorded reports under the first one's group.
- The script hash command hashed CMS content without rendering it, so the hashes did not match the page, and scoped
  all-store-view entities to the first store view.
- Mass conversion of report groups used the wrong collection; conversion deleted reports even when it failed.
- Select All in the reports of one group deleted or converted every report.
- Report groups for all store views showed an empty Store View cell.
- The script hash command hashed default configuration values that a website or store value overrides, and missed
  values set in `app/etc/env.php`/`config.php`.
- Whitelist grid export failed with a TypeError; it now writes store view codes and re-imports.
- An entry without stores is refused on save instead of becoming an all-stores entry.
- Legacy report-group merge no longer fails on values the table collation treats as equal.
- `report-to` stripping matched a URL path ending in `/report-to` and could merge two directives.
- Whitelist store scope is stored in a link table instead of a comma-separated column matched with `LIKE`.

### Added
- Whitelist entries have an area: storefront, admin or both.
- Reporting API (`application/reports+json`) reports.
- Trusted parent domains for subdomain consolidation; report rate limit and size limit settings.
- System message when a header had to be sent unsplit above the limit.
- The violation reports system message counts only violations recorded since the admin last opened the reports and
  disappears when they do (**Notify about new violations**, on by default). In 1.x it stayed while any report group
  was pending.
- `--yes` for `hryvinskyi:csp:generate-script-hashes`.
- Extension points: `PolicyOptimizationStepInterface`, `ViolationReportParserInterface`,
  `ReportCleanupStrategyInterface`, `DynamicPolicyRegistryInterface`.
- Header processing contracts: `PolicySplitterInterface`, `ResponseHeaderLinesInterface`,
  `OversizedHeaderNoticeInterface`. The `PolicySplitterInterface` preference checks the parts of whichever strategy
  is set as its `strategy` argument (default `Split\DirectiveFamilySplitter`) and sends the header whole when they
  would change what the policy allows or exceed the limit. The headers processed are the `headerNames` argument of
  `Model\Response\CspHeaderProcessor`.

### Changed
- Report cleanup is on by default (30 days) and deletes by last report time in batches, then pending groups left
  without reports.
- Report groups are keyed by governing directive (`script-src-attr` → `script-src`, `worker-src` → `child-src`, …),
  store view and area.
- The module no longer overrides core policies in `config.xml` (storefront `script-src`, `frame-ancestors`) or adds a
  policy for a third-party checkout page.
- Core's Report URI fields are no longer hidden.
- Admin pages report to the admin URL as the backend builds it (custom admin URL, else the default-scope base URL),
  not the default store view's URL.
- A split header keeps `default-src` in one part, so prefetch and prerender stay restricted; that part gets a
  permissive source list for each directive another part restricts.
- `DynamicPolicyRegistryInterface::allow()` no longer throws: hashes may be a list or `[hash => algorithm]`
  (sha256/384/512), and an invalid directive, host or hash is logged and skipped.
- `DynamicCspProvider` hash methods accept the 1.x `[hash => 'sha256']` map.
- Optimising and splitting a header takes about 1 ms instead of about 20 ms for an 11 KB policy, without caching:
  parsed sources and canonical source lists are remembered within the request, covering wildcards are looked up by
  domain suffix, and removing a redundant directive compares only the request types it governs.

### Removed (backward-incompatible)
- `Api\ConfigInterface` (split into `Api\Config\RulesConfigInterface`, `OptimizationConfigInterface`,
  `HeaderSplittingConfigInterface`, `ReportingConfigInterface`, `ReportCleanupConfigInterface`).
- `CachedCspManagerInterface`, `Api\Block\*`, `Api\Cache\*`, `Api\Serializer\*`, the `hryvinskyi_csp_policies` cache
  type, block observers.
- `CspHeaderSplitterInterface` (use `PolicySplitterInterface`, which returns the parts instead of writing them to the
  response), `LaminasPluginRegistrarInterface` (use `ResponseHeaderLinesInterface`), `CspValueOptimizerInterface`
  (add a `PolicyOptimizationStepInterface`), `CspReportParserInterface`,
  `BlockedUriValueExtractorInterface`,
  `DomainMatcherInterface`, `PolicyCollectionMergerInterface`, `SearchCriteriaFilterInterface`,
  `Whitelist\SearchCriteria\*`.
- `ReportRepositoryInterface::saveFromCspReport()`, `deleteByDomainAndPolicy()`;
  `ReportGroupRepositoryInterface::saveFromCspReport()`, `deleteByValueAndPolicy()`;
  `WhitelistRepositoryInterface::getWhitelistByParams()` (use `findByNaturalKey()`).
- `WhitelistInterface::getStoreIds()`/`setStoreIds()` now take and return `int[]` (data key `store_id`);
  the `STORE_IDS` constant is gone.
- `ReportGroupInterface::STATUS_CODE_*` and `Status::fromCode()`/`getStatusCode()` (use the `Status` enum).
- `ReportCleanupInterface` methods `cleanByDate()`, `cleanByCount()`, `countByDate()`, `countByCount()`,
  `getTotalCount()` (use `clean($mode, $threshold)` and `countAffected($mode, $threshold)`).
- `hryvinskyi:csp:cache:flush` does nothing and will be removed in 3.0.0.
- `DynamicCspProvider` keeps every 1.x method; the trailing `$key` argument is ignored.

### Upgrade
1. Back up the database, then run `bin/magento setup:upgrade` (preferably on a copy of production data first). It
   adds the `area` columns, creates the whitelist store table and moves `store_ids` into it (ids of deleted stores are
   dropped; an entry left with no store is disabled instead of widened to all stores). It splits entries whose value
   held several sources into one entry per source and disables entries the new rules refuse, logging each change to
   `system.log`. Report groups recorded before 2.0.0 move to all store views and both areas under their governing
   directive, merging groups that collide; their Deny and Skip decisions keep applying in every store view and area.
2. Run `bin/magento cache:flush` once: entries of the removed cache type were stored for a year and `cache:clean`
   no longer reaches them.
3. Grant the new ACL resources to the admin roles that manage the policy; other roles lose access.
4. Behind a proxy or CDN, configure both `alternativeHeaders` and `trustedProxies` of
   `Magento\Framework\HTTP\PhpEnvironment\RemoteAddress` (see README). With the header alone, clients choose their own
   address and the report rate limit does not hold.
5. If you used subdomain consolidation, list your trusted domains: nothing is consolidated until you do.
6. If you used header splitting, compare the response header size before and after the upgrade against your web
   server and proxy limits: correct splitting repeats directives and may send a large header whole.
7. With the built-in full-page cache, sources added from templates are missing on cached pages (see README); whitelist
   them in the admin.
8. The first cron run after the upgrade deletes reports not seen for 30 days.

## [1.3.0] - 2026-04-10
### Fixed
- **[CRITICAL] Header splitting now preserves `default-src`**: Previously, `default-src` was dropped during header splitting, causing directives not present in a split part to fall back to "unrestricted" instead of the intended `default-src` policy. `default-src` and `report-uri` are now included in every split header part.
- **Header splitting edge case**: Fixed silent header loss when the CSP header only contained `default-src` and/or `report-uri` directives.
- **RedundancyCalculator order-independent**: Redundancy detection now works regardless of `rule_id` insertion order. A host covered by a wildcard with a higher `rule_id` is now correctly flagged as redundant.
- **StoreUrlCollector directive targeting**: Store URLs are now only added to relevant directives (`default-src`, `script-src`, `style-src`, `img-src`, `font-src`, `connect-src`, `media-src`) instead of all 14 fetch directives, reducing header bloat.

### Added
- **Default-src consolidation** (`enable_default_src_consolidation`): Values shared across all fallback-eligible directives are automatically moved into `default-src` and removed from individual directives. This can reduce header size by 40-70%. Respects CSP spec: `frame-ancestors`, `base-uri`, and `form-action` are excluded since they do not inherit from `default-src`. Skips consolidation when existing `default-src` contains `'none'`.
- **Subdomain-to-wildcard consolidation** (`enable_subdomain_wildcard_consolidation`): When N or more subdomains of the same parent domain exist (e.g., `api.google.com`, `maps.google.com`, `fonts.google.com`), they are automatically replaced with `*.parent.com`. Configurable threshold via `subdomain_wildcard_threshold` (default: 3). Port-bearing hosts are excluded from consolidation.
- **Scheme and path stripping** (`enable_scheme_path_stripping`): Strips `https://` and `http://` prefixes and `/path` suffixes from host values during optimization. In CSP, `example.com` matches both schemes, so the scheme prefix is redundant. Preserves ports, keywords, hashes, and nonces.
- New configuration options at **Stores > Configuration > Security > Content Security Policy > General**:
  - Enable default-src consolidation
  - Enable subdomain-to-wildcard consolidation
  - Subdomain wildcard threshold (default: 3)
  - Enable scheme and path stripping
- Comprehensive unit tests for all new features (174 total tests, 366 assertions)
- New test files: `LaminasCspHeaderSplitterTest`, `StoreUrlCollectorTest`

## [1.2.4] - 2026-02-18
### Added
- Automatic cleanup of old CSP violation reports via cron (daily at 2 AM)
- Two cleanup modes: **By Date** (delete reports older than N days) and **By Record Count** (keep only N newest reports)
- Admin configuration at Stores > Configuration > Security > Content Security Policy > Report Cleanup
- Console command `hryvinskyi:csp:report:clean` with `--mode`, `--threshold`, and `--dry-run` options
- `ReportCleanupInterface` service for programmatic report cleanup

## [1.2.2] - 2026-02-02
### Added
- Added extensible admin menu integration using Hryvinskyi_Base module
- Added SVG icons for menu items (Whitelist, Violation Report, Configuration)
- Added current page highlighting with visual indicator in admin menu
- Added Hryvinskyi_Base module as a dependency

### Changed
- Refactored admin layout files to use shared menu system via `hryvinskyi_csp_menu` layout handle
- Updated all CSP admin pages to display page-specific titles

## [1.2.1] - 2026-01-30
### Fixed
- Fixed bug in `StoreUrlCollector` that incorrectly set `inlineAllowed=true` for `script-src` policies
- Corrected FetchPolicy constructor parameter comments to match actual parameter names
- The `inline` config setting now correctly controls whether `'unsafe-inline'` appears in CSP headers
- Fixed reports not being deleted when equivalent whitelist entries already exist during mass conversion
- `WhitelistManager::processNewWhitelist()` now calls `deleteRelatedReports()` for all result types

### Added
- Added `RESULT_REDUNDANT` constant to `WhitelistManagerInterface` for entries covered by existing wildcards
- Added duplicate and redundancy checking during CSP report conversion:
  - Detects if a new entry is already covered by an existing wildcard (e.g., `cdn.example.com` when `*.example.com` exists)
  - Detects if a new wildcard is covered by a broader existing wildcard (e.g., `*.sub.example.com` when `*.example.com` exists)
  - Automatically removes existing entries that become redundant when adding a new wildcard
- Separate warning message in admin for reports skipped due to wildcard coverage vs exact duplicates

### Improved
- Enhanced `WhitelistManager` with `DomainMatcherInterface` integration for wildcard matching
- Mass convert now shows distinct counts for: converted, existing duplicates, redundant (wildcard-covered), and errors

## [1.2.0] - 2026-01-30
### Added
- Added CSP value optimization feature to remove duplicate and redundant entries from CSP headers
- New `CspValueOptimizerInterface` and `CspValueOptimizer` for processing CSP header values
- Configuration option to enable/disable CSP value optimization (removes exact duplicates like `data:` appearing twice)
- Configuration option to enable/disable redundant wildcard removal (removes entries covered by wildcards, e.g., `www.example.com` when `*.example.com` exists)
- Automatic detection and warning for unrestricted `*` wildcards in CSP directives
- Logging of optimization results showing bytes saved
- **Redundancy Status Indicator**: New column in whitelist grid showing whether entries are unique, duplicate, or redundant
- **Hash Validation Filtering**: Filter whitelist entries by hash validation status (Valid, Invalid, Not Verified, N/A)
- **Redundancy Status Filtering**: Filter whitelist entries by redundancy status (Unique, Duplicate, Redundant, N/A)
- **Computed Column Sorting**: Sort whitelist grid by Hash Validation and Redundancy Status columns
- New `DomainMatcherInterface` and `DomainMatcher` service for shared domain matching logic
- New `RedundancyCalculatorInterface` and `RedundancyCalculator` for computing entry redundancy
- New `HashValidationCalculatorInterface` and `HashValidationCalculator` for computing hash validation status
- Custom `ListingDataProvider` with PHP-based filtering and sorting for computed columns
- Comprehensive unit tests for all new services

### Improved
- Enhanced `LaminasCspHeaderProcessor` with integrated value optimization before header splitting
- Enhanced `DefaultCspHeaderProcessor` with integrated value optimization support
- CSP headers are now sorted consistently: keywords first, then wildcards, then domains alphabetically
- Refactored `CspValueOptimizer` to use shared `DomainMatcher` service (DRY principle)
- Grid columns now support both filtering and sorting for computed values

### Technical Details
- New admin configuration fields in **Stores > Configuration > Security > Content Security Policy > General**:
  - **Enable CSP value optimization**: Removes duplicate values from CSP directives
  - **Enable redundant wildcard removal**: Removes entries already covered by wildcards (depends on optimization being enabled)
- Optimization runs automatically when enabled, before header splitting (if enabled)
- Debug logging available when debug mode is enabled to track removed redundant entries
- Redundancy detection compares host-type entries within the same policy directive:
  - **Unique**: No other entry with the same value exists
  - **Duplicate**: Exact duplicate of another entry
  - **Redundant**: Covered by a wildcard pattern (e.g., `www.example.com` when `*.example.com` exists)
  - **N/A**: Non-host value types (hash, nonce, keyword)

## [1.1.7] - 2026-01-29
### Fixed
- Fixed TypeError in Import controller: `getValueAlgorithm()` could return null but `getWhitelistByParams()` expected string
- Fixed unique constraint violation during CSV/XML import by preserving `rule_id` when updating existing records
- Added fallback mechanism for constraint violations with direct database lookup to find and update existing records
- Normalized `value_algorithm` to empty string when null/empty to ensure consistent duplicate detection

### Improved
- Enhanced import modal with detailed CSV headers documentation table showing field names, types, and available values
- Added `WhitelistResource` dependency injection for proper database access

## [1.1.4] - 2025-09-18
### Fixed
Reduced column lengths in hryvinskyi_csp_whitelist table to resolve
  MariaDB 3072-byte key limit error:
  - policy: 255→50 characters
  - value_type: 255→50 characters
  - value_algorithm: 50 characters (unchanged)
  - value: 255 characters (unchanged)

  Total unique constraint key size: (50+50+50+255)×4 = 1420 bytes

## [1.1.3] - 2025-07-25
### Added
- Added block-level CSP policy caching system for restoring adding dynamic csp from cached blocks 
- Introduced `BlockCacheDetectorInterface` and `BlockCacheDetector` for detecting cacheable blocks
- Added `BlockCspPolicyHandlerInterface` and `BlockCspPolicyHandler` for managing CSP policies during block rendering
- Implemented `CspPolicyTrackerInterface` and `CspPolicyTracker` for tracking CSP policy changes during block lifecycle
- Created `BlockCspPolicyCacheInterface` and `BlockCspPolicyCache` for caching block-specific CSP policies
- Added `BlockHtmlBeforeObserver` and `BlockHtmlAfterObserver` to handle CSP policies during block rendering events
- Enhanced dependency injection configuration with block-level CSP cache system preferences

### Technical Details
- Block CSP policies are now tracked and cached individually to optimize performance and restoring adding dynamic CSP from cached blocks
- Observers integrate with Magento's block rendering lifecycle (`core_block_abstract_to_html_before` and `core_block_abstract_to_html_after` events)
- New caching layer reduces redundant CSP policy calculations for frequently rendered blocks

## [1.1.2] - 2025-07-24
### Added
- Added `CspNonceProvider` ViewModel class for easy nonce generation in templates
- Added `CspHashGenerator` ViewModel class for generating script hashes and then adding them to the whitelist
- Added `DynamicCspProvider` class for dynamic adding CSP
- Added mass convert functionality for CSP report groups in the admin panel
- Enhanced report group listing UI component with mass convert action button
- Improved cached CSP manager with better policy serialization and caching strategies
- Enhanced CSP hash generator with improved script scanning capabilities
- Extended command-line tools with better error handling and progress reporting

## [1.1.0-alpha] - 2025-05-23
### Added
- Added grouping functionality for CSP reports in the admin panel

## [1.0.10] - 2025-05-07
### Added
- Added possibility to filter whitelist by hash validation status

## [1.0.9.1] - 2025-05-06
### Added
- Introduced `EXCLUDE_SCRIPT_TYPES` configuration for excluding specific script types from hash generation

### Fixed
- Corrected the logic for retrieving website ID from store ID

## [1.0.9] - 2025-05-06
### Added
- Enhanced script hash validation with visual indicators in admin grid. Hash validation indicators (valid, invalid, not verified, not applicable)
- New command-line tool `hryvinskyi:csp:generate-script-hashes` to scan CMS entities for inline scripts
- Support for storing script content alongside hash values for validation
- Automatic hash generation for inline scripts using SHA-256
- Hash validation indicators in the admin UI (valid, invalid, not verified, not applicable)

### Fixed
- Resolved issue with CSP merging

## [1.0.8]
### Added
- Added CSP header splitting functionality to handle large CSP headers
- Added Laminas HTTP integration for proper multi-header handling
- Created new interfaces: CspHeaderProcessorInterface, CspHeaderSplitterInterface, LaminasPluginRegistrarInterface
- Added custom logging capability using hryvinskyi/magento2-logger module
- Added configuration options for CSP header splitting
- Added diagnostics and detailed logging of header splitting operations

### Fixed
- Fixed issue with large CSP headers being truncated or rejected by servers

## [1.0.7]
### Added
- Added support statuses for reports (Pending, Denied, Skipped)

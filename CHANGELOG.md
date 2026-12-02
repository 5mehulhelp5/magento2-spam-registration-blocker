# Changelog

## 1.0.0 (2026-12-04)
- First release.
- Hidden honeypot field on the storefront registration form (Luma and Hyva, through the `form.additional.info` container).
- Signed form timestamp (HMAC with the store crypt key) and a minimum fill time, default 3 seconds.
- Disposable email domain block with a bundled list of 211 domains, plus admin lists for extra and allowed domains.
- Per-IP limit on new accounts, default 5 per 60 minutes, counted in the Magento cache.
- Block links and template text (`{{`) in first and last names.
- Domain, name and IP checks also cover the GraphQL `createCustomer` and `createCustomerV2` mutations.
- Read-only CLI report `bin/magento mconnect:spam:list [--days=30]`.
- Blocked attempts logged to `var/log/spam_registration_blocker.log` with reason, IP and email domain only.

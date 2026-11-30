# Apple Wallet Passes

This backend now generates signed `.pkpass` bundles to be consumed by `FlutterWalletCard.addFromFile(...)`.

## Required environment

1. `APPLE_WALLET_CERTIFICATE` – path (absolute or relative to `base_path`) to your Apple Wallet `.p12` export. Update the path in `.env` (the config will automatically prepend `file://`).
2. `APPLE_WALLET_CERTIFICATE_PASSWORD` – the password you used when exporting the `.p12`.
3. `APPLE_WALLET_WWDR_CERTIFICATE` – path to the Apple WWDR CA bundle (`AppleWWDRCA.pem`). Download it from the Apple Developer website and store it near your cert.
4. `APPLE_WALLET_PASS_TYPE_IDENTIFIER` – the pass identifier that matches your Apple developer pass type.
5. (Optional) `APPLE_WALLET_PASS_AUTH_TOKEN` and `APPLE_WALLET_PASS_WEB_SERVICE_URL` – only needed if you enable the web-service update URL configured in the pass.

## Notes

- Place all certificate files somewhere under `storage/app` (they are ignored there) and reference them via `file:///full/path/to/file`.
- The generated pass packages include `pass.json`, the required `icon`/`logo` assets, a manifest with SHA-1 hashes, and an OpenSSL-generated DER signature.
- On the mobile side, stream the `/api/cards/{card}/wallet-pass` endpoint and feed the downloaded `.pkpass` into `FlutterWalletCard.addFromFile(...)`.


# Authenticating requests

To authenticate requests, include an **`Authorization`** header with the value **`"Bearer {YOUR_API_KEY}"`**.

All authenticated endpoints are marked with a `requires authentication` badge in the documentation below.

Authenticate using a Bearer token. Supports Sanctum tokens or API keys generated from the dashboard. Login via `POST /api/login` to get a session, or use an API key from your profile settings.

# APP_KEY Rotation Procedure

## Overview

The `APP_KEY` is the master encryption key for the Laravel application. It is used for:

- **Security challenges** (HMAC-SHA256 for 6-digit codes)
- **Email verification** (HMAC-SHA256 for 6-digit codes)
- **Password reset tokens** (signed/encrypted)
- **Session encryption** (if `SESSION_ENCRYPT=true`)
- **Signed URLs** (interview responses, team invitations)
- **Encrypted casts** (Company API tokens, JobApplication payload)
- **Remember tokens** (hashed)

## When to Rotate

- Suspected key compromise
- Annual security hygiene (recommended)
- After personnel changes with access to `.env`
- Compliance requirements (PCI-DSS, SOC 2)

## Rotation Procedure

### 1. Preparation (Pre-Rotation)

```bash
# 1. Generate new key
php artisan key:generate --show

# 2. Backup current .env
cp .env .env.backup.$(date +%Y%m%d)

# 3. Note the OLD key for emergency rollback
OLD_KEY=$(grep APP_KEY .env | cut -d= -f2)
echo "OLD_KEY=$OLD_KEY" > /secure/location/key-backup.txt
```

### 2. Rotation (Zero-Downtime Strategy)

**Option A: Immediate Rotation (causes logout)**
```bash
# Update .env with new key
sed -i 's/APP_KEY=.*/APP_KEY=base64:NEW_KEY/' .env

# Clear config cache
php artisan config:clear

# All users will be logged out (sessions invalidated)
# Security challenges, password reset links, signed URLs will be invalid
```

**Option B: Phased Rotation (Recommended for Production)**

1. **Add new key as secondary** (requires code change):
   ```php
   // config/app.php - add key versioning
   'key' => [
       'current' => env('APP_KEY'),
       'previous' => env('APP_KEY_PREVIOUS'), // for verification during transition
   ],
   ```

2. **Deploy code that accepts both keys** for verification (HMAC)

3. **Rotate primary key** in `.env`

4. **After 24-48 hours**, remove previous key support

### 3. Post-Rotation

```bash
# 1. Verify application works
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 2. Test critical flows:
#    - Login / session persistence
#    - Security challenge (sensitive actions)
#    - Email verification
#    - Password reset
#    - Signed interview links
#    - Team invitation links

# 3. Monitor logs for decryption errors
tail -f storage/logs/laravel.log | grep -i "decrypt\|mac\|invalid"
```

### 4. Emergency Rollback

```bash
# Restore old key
sed -i "s/APP_KEY=.*/APP_KEY=$OLD_KEY/" .env
php artisan config:clear
php artisan config:cache
```

## Key Versioning Implementation (Future Enhancement)

For zero-downtime rotation, implement key versioning:

```php
// app/Services/KeyVersioningService.php
class KeyVersioningService
{
    public function sign(string $payload): string
    {
        $version = config('app.key.current_version', 1);
        $key = config("app.key.v{$version}");
        $signature = hash_hmac('sha256', $payload, $key);
        return "v{$version}:{$signature}";
    }

    public function verify(string $payload, string $signature): bool
    {
        foreach (config('app.key.versions', []) as $version => $key) {
            $expected = "v{$version}:".hash_hmac('sha256', $payload, $key);
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }
        return false;
    }
}
```

## Affected Systems Checklist

| System | Uses APP_KEY | Recovery After Rotation |
|--------|--------------|-------------------------|
| User sessions | Yes (if encrypted) | Re-login required |
| Security challenges | Yes (HMAC) | New challenges needed |
| Email verification | Yes (HMAC) | New codes needed |
| Password reset tokens | Yes (signed) | New reset emails needed |
| Signed interview URLs | Yes | New invitations needed |
| Team invitation URLs | Yes | New invitations needed |
| Encrypted API tokens | Yes (cast) | Re-save tokens needed |
| Encrypted job payloads | Yes (cast) | Re-submit or decrypt with old key |

## Compliance Notes

- Document each rotation in security audit log
- Retain old key for 30 days for forensic purposes
- Notify security team before rotation
- Update key in secret manager (AWS Secrets Manager, HashiCorp Vault, etc.)
# Encryption Module for Trongate

A simple, secure encryption module for Trongate v2 using AES-128-GCM authenticated encryption.

## Features

- AES-128-GCM encryption (authenticated encryption with associated data)
- Automatic IV generation for each encryption operation
- Authentication tag verification to detect tampering
- Simple two-method API: `encrypt()` and `decrypt()`

## Installation

### Step 1: Copy the Module

Copy the `encryption` folder into your Trongate `modules/` directory:

```
modules/
  encryption/
    Encryption.php
```

### Step 2: Create the Config File

Create a new file at `config/encryption.php`:

```php
<?php
/**
 * Encryption Configuration
 */

define('ENCRYPTION_KEY', '');  // Your key goes here
```

### Step 3: Generate Your Encryption Key

1. Make sure your environment is set to development mode (`ENV = 'dev'` in `config/config.php`)
2. Visit `https://yoursite.com/encryption/make_key` in your browser
3. Copy the generated key
4. Paste it into `config/encryption.php`:

```php
define('ENCRYPTION_KEY', 'your-generated-key-here');
```

**Important:** The `make_key` endpoint only works in development mode for security reasons.

## Usage

### Encrypting Data

```php
// From any controller
$encrypted = $this->encryption->encrypt('sensitive data');

// Store $encrypted in your database
$this->db->insert(['secret_field' => $encrypted], 'my_table');
```

### Decrypting Data

```php
// Retrieve encrypted data from database
$row = $this->db->get_where($id, 'my_table');

// Decrypt it
$plaintext = $this->encryption->decrypt($row->secret_field);

if ($plaintext === false) {
    // Decryption failed - data may have been tampered with
}
```

### Complete Example

```php
<?php
class Members extends Trongate {

    function create_member(): void {
        $first_name = post('first_name');
        $last_name = post('last_name');
        
        // Encrypt sensitive fields
        $data['first_name'] = $this->encryption->encrypt($first_name);
        $data['last_name'] = $this->encryption->encrypt($last_name);
        $data['email'] = post('email');  // Not encrypted (needed for lookups)
        
        $this->db->insert($data, 'members');
    }

    function show_member(): void {
        $member_id = segment(3, 'int');
        $member = $this->db->get_where($member_id, 'members');
        
        // Decrypt for display
        $data['first_name'] = $this->encryption->decrypt($member->first_name);
        $data['last_name'] = $this->encryption->decrypt($member->last_name);
        $data['view_file'] = 'show_member';
        
        $this->view('show_member', $data);
    }

}
```

## Security Best Practices

### Protect Your Key

1. **Never commit your key to version control.** Add `config/encryption.php` to your `.gitignore` file:
   
   ```
   config/encryption.php
   ```

2. **Keep a secure backup.** If you lose your encryption key, all data encrypted with it is permanently unrecoverable.

3. **Use different keys for different environments.** Your development, staging, and production environments should each have their own unique key.

### Key Storage Options

**Option A: Config File (Simple)**

Store the key in `config/encryption.php` as shown above. This is suitable for most applications.

**Option B: Environment Variable (More Secure)**

For production environments, you can use an environment variable:

```php
// config/encryption.php
<?php
$key = getenv('TRONGATE_ENCRYPTION_KEY');

if ($key === false || $key === '') {
    trigger_error('TRONGATE_ENCRYPTION_KEY environment variable not set', E_USER_ERROR);
}

define('ENCRYPTION_KEY', $key);
```

Then set the environment variable on your server:

```bash
# Apache (.htaccess or virtual host config)
SetEnv TRONGATE_ENCRYPTION_KEY "your-key-here"

# Nginx (fastcgi_params or location block)
fastcgi_param TRONGATE_ENCRYPTION_KEY "your-key-here";

# Linux shell (add to ~/.bashrc or /etc/environment)
export TRONGATE_ENCRYPTION_KEY="your-key-here"
```

### What to Encrypt

**Do encrypt:**
- Personal names
- Addresses
- Phone numbers
- Medical information
- Financial details
- Any sensitive personal data

**Don't encrypt:**
- Fields you need to search or filter by (encrypted data can't be searched)
- Primary keys
- Foreign keys
- Non-sensitive data

### Key Rotation

If you need to change your encryption key (e.g., after a suspected breach):

1. Generate a new key
2. Write a migration script that:
   - Decrypts all data using the old key
   - Re-encrypts all data using the new key
3. Update `config/encryption.php` with the new key
4. Securely delete the old key

## Technical Details

### Algorithm

This module uses **AES-128-GCM** (Galois/Counter Mode), which provides:

- **Confidentiality:** Data cannot be read without the key
- **Authenticity:** Any tampering with the encrypted data is detected
- **Integrity:** The authentication tag verifies the data hasn't been modified

### Encrypted String Format

The encrypted output is a concatenated string:

```
[IV: 24 hex chars][Auth Tag: 32 hex chars][Ciphertext: base64]
```

- **IV (Initialization Vector):** 12 bytes, randomly generated for each encryption
- **Auth Tag:** 16 bytes, generated by GCM mode for authentication
- **Ciphertext:** The encrypted data, base64 encoded

### Requirements

- PHP 7.4+ (for typed properties)
- OpenSSL extension enabled

## Troubleshooting

### "Encryption key not configured" Error

Make sure:
1. The file `config/encryption.php` exists
2. The `ENCRYPTION_KEY` constant is defined and not empty
3. The key was generated using the `make_key` method

### Decryption Returns False

This can happen if:
- The encrypted data has been modified or corrupted
- You're using a different key than the one used to encrypt the data
- The encrypted string format is invalid

### "make_key" Returns 403 Forbidden

The key generation endpoint only works in development mode. Check that `ENV` is set to `'dev'` in `config/config.php`.

## License

This module is part of the Trongate ecosystem and is released under the MIT License.

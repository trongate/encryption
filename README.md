# Encryption Module for Trongate v2

A simple, secure encryption module for Trongate v2 using AES-128-GCM authenticated encryption.

## Features

* AES-128-GCM encryption (authenticated encryption with associated data)
* Automatic IV generation for each encryption operation
* Authentication tag verification to detect tampering
* Simple two-method API: `encrypt()` and `decrypt()`
* Optimized for Trongate v2 directory structure

## Installation

### Step 1: Copy the Module

Copy the `encryption` folder into your Trongate `modules/` directory:

```
modules/
  encryption/
    Encryption.php

```

### Step 2: Create the Config File

Create a new file at `config/encryption.php`. This file is used to store your secret key. By default, Trongate installations include the `config/` directory in `.gitignore`, ensuring your key is never accidentally uploaded to GitHub.

Create `config/encryption.php` with the following content:

```php
<?php
/**
 * Encryption Configuration
 */

define('ENCRYPTION_KEY', '');  // Your key goes here

```

### Step 3: Generate Your Encryption Key

1. Make sure your environment is set to development mode (`ENV = 'dev'` in `config/config.php`).
2. Visit `https://yoursite.com/encryption/make_key` in your browser.
3. Copy the generated 32-character hex key.
4. Paste it into your new `config/encryption.php` file:

```php
define('ENCRYPTION_KEY', 'your-generated-key-here');

```

**Important:** The `make_key` endpoint only works in development mode for security reasons.

## Usage

### Database Preparation

Encrypted strings are longer than plaintext. For fields like `first_name` or `last_name`, use a **VARCHAR(255)** or **TEXT** column type.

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
    // Decryption failed - data may have been tampered with or key is wrong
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
        // Recommended DB Column: VARCHAR(255)
        $data['first_name'] = $this->encryption->encrypt($first_name);
        $data['last_name'] = $this->encryption->encrypt($last_name);
        
        // Not encrypted (needed for login lookups and searches)
        $data['username'] = post('username');
        $data['email'] = post('email');  
        
        $this->db->insert($data, 'members');
    }

    function show_member(): void {
        $member_id = segment(3, 'int');
        $member = $this->db->get_where($member_id, 'members');
        
        // Decrypt for display
        $data['first_name'] = $this->encryption->decrypt($member->first_name);
        $data['last_name'] = $this->encryption->decrypt($member->last_name);
        $data['username'] = $member->username;
        
        $data['view_file'] = 'show_member';
        $this->view('show_member', $data);
    }

}

```

## Security Best Practices

### Protect Your Key

1. **Leverage .gitignore.** Ensure your `config/` directory is ignored by version control. This prevents your `ENCRYPTION_KEY` from being leaked on public repositories.
2. **Keep a secure backup.** If you lose your encryption key, all data encrypted with it is permanently unrecoverable.
3. **Use different keys for different environments.** Your development and production environments should each have their own unique key.

### Key Storage for Production

For high-security production environments, you can use an environment variable instead of a hardcoded string:

```php
// config/encryption.php
<?php
$key = getenv('TRONGATE_ENCRYPTION_KEY');

if ($key === false || $key === '') {
    trigger_error('TRONGATE_ENCRYPTION_KEY environment variable not set', E_USER_ERROR);
}

define('ENCRYPTION_KEY', $key);

```

### What to Encrypt

**Do encrypt:**

* Personal names, addresses, and phone numbers.
* Medical or financial records.
* Any PII (Personally Identifiable Information).

**Don't encrypt:**

* Fields you need to search, sort, or filter by (SQL cannot "search" inside encrypted strings).
* Primary keys and Foreign keys.
* Usernames or emails used for login.

## Technical Details

### Algorithm

This module uses **AES-128-GCM** (Galois/Counter Mode).

* **Confidentiality:** Data cannot be read without the key.
* **Authenticity:** The module detects if the encrypted data has been tampered with.
* **Integrity:** The GCM authentication tag ensures the data is exactly as it was when encrypted.

### Encrypted String Format

The output is a single string containing the IV, the Tag, and the Ciphertext:

```
[IV: 24 hex chars][Auth Tag: 32 hex chars][Ciphertext: base64]

```

## Troubleshooting

### "Encryption key not configured" Error

Verify that `config/encryption.php` exists and that the `ENCRYPTION_KEY` constant is correctly defined.

### Decryption Returns False

This occurs if the data was tampered with in the database, the wrong key is being used, or the encrypted string was truncated (check your DB column length).

## License

Released under the MIT License as part of the Trongate ecosystem.
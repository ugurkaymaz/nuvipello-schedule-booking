# Privacy and data

**Stored:** name, email, optional phone and note, number of guests, consent time, policy version, and the audit trail of staff actions. Custom answers are stored with the request.

**Consent:** the form requires a privacy checkbox and records the policy version shown.

**Retention:** Settings > retention. When set above 0, a daily job removes contact fields after the appointment plus the chosen days. Counts and statuses stay. Backups are not touched.

**External services:** none. The plugin makes no external requests. Email goes through WordPress.

**Deleting the plugin** keeps data. To remove everything add `define( 'NUVSB_REMOVE_DATA', true );` to wp-config.php first.

**Your duties:** publish a privacy policy that lists what you collect and why. Avoid asking for medical or other special-category details in free-text fields.

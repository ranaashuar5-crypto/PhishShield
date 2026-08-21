SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login DATETIME NULL,
    INDEX idx_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS analyses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    analysis_type ENUM('email','url') NOT NULL,
    input_preview VARCHAR(255) NOT NULL,
    input_hash CHAR(64) NOT NULL,
    risk_score DECIMAL(5,1) NOT NULL,
    classification VARCHAR(50) NOT NULL,
    suspicious_elements JSON NULL,
    explanation TEXT NOT NULL,
    recommendations JSON NULL,
    engine VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_analyses_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_analyses_user_created (user_id, created_at),
    INDEX idx_analyses_risk (risk_score)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS training_modules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    slug VARCHAR(190) NOT NULL UNIQUE,
    description VARCHAR(500) NOT NULL,
    content MEDIUMTEXT NOT NULL,
    difficulty ENUM('Beginner','Intermediate','Advanced') NOT NULL DEFAULT 'Beginner',
    estimated_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 10,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quiz_questions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    module_id INT UNSIGNED NOT NULL,
    question TEXT NOT NULL,
    option_a VARCHAR(500) NOT NULL,
    option_b VARCHAR(500) NOT NULL,
    option_c VARCHAR(500) NOT NULL,
    option_d VARCHAR(500) NOT NULL,
    correct_option ENUM('A','B','C','D') NOT NULL,
    explanation TEXT NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_questions_module FOREIGN KEY (module_id) REFERENCES training_modules(id) ON DELETE CASCADE,
    INDEX idx_questions_module_order (module_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS training_attempts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    module_id INT UNSIGNED NOT NULL,
    score SMALLINT UNSIGNED NOT NULL,
    total_questions SMALLINT UNSIGNED NOT NULL,
    percentage DECIMAL(5,1) NOT NULL,
    answers JSON NULL,
    completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_attempts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_attempts_module FOREIGN KEY (module_id) REFERENCES training_modules(id) ON DELETE CASCADE,
    INDEX idx_attempts_user_module (user_id, module_id),
    INDEX idx_attempts_completed (completed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_progress (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    module_id INT UNSIGNED NOT NULL,
    best_score DECIMAL(5,1) NOT NULL DEFAULT 0,
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    completed TINYINT(1) NOT NULL DEFAULT 0,
    last_attempt_at DATETIME NULL,
    UNIQUE KEY uq_progress_user_module (user_id, module_id),
    CONSTRAINT fk_progress_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_progress_module FOREIGN KEY (module_id) REFERENCES training_modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL,
    action VARCHAR(120) NOT NULL,
    details VARCHAR(500) NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_logs_created (created_at),
    INDEX idx_logs_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO training_modules (title, slug, description, content, difficulty, estimated_minutes, is_active)
VALUES
('Recognising Phishing Emails', 'recognising-phishing-emails', 'Learn how urgency, sender impersonation, malicious links and unexpected attachments are used in phishing emails.',
'<h3>Start with the sender</h3><p>Attackers often imitate banks, universities, delivery companies or managers. Read the complete email address, not only the display name. A familiar name can be paired with an unrelated domain.</p><h3>Question urgency</h3><p>Phishing messages often claim that an account will be closed, a payment failed or immediate action is required. Pause before responding. Legitimate organisations normally provide a safe path through their official website.</p><h3>Inspect links safely</h3><p>Do not click first. Hover over a link on a computer or press and hold it on a mobile device to inspect the destination. Focus on the registered domain. Extra words before the domain do not make a link genuine.</p><h3>Handle attachments carefully</h3><p>Unexpected invoices, password-protected archives and files requesting macros can be dangerous. Verify the request using a separate trusted communication channel.</p><h3>Report and verify</h3><p>Use the organisation’s official reporting process. Contact the sender through a known phone number or a new message rather than replying to the suspicious email.</p>',
'Beginner', 12, 1),
('Safe URL and Website Checking', 'safe-url-and-website-checking', 'Understand domains, HTTPS, misleading subdomains, shortened links and fake login pages.',
'<h3>Read domains from right to left</h3><p>The registered domain is usually the main name immediately before the top-level domain. In login.example-security.com, the real registered domain may be example-security.com. Attackers can place a trusted brand name in a subdomain to mislead users.</p><h3>HTTPS is not proof of trust</h3><p>HTTPS protects data while it travels between the browser and the website. Criminal websites can also use HTTPS. Treat it as one signal, not a guarantee.</p><h3>Watch for look-alike text</h3><p>Misspellings, added hyphens, unusual top-level domains, punycode and substituted characters can create addresses that look familiar at a glance.</p><h3>Avoid unexpected login links</h3><p>Open a trusted bookmark or type the official address manually. Password managers can also help because they normally fill credentials only on the saved domain.</p><h3>Use layered checks</h3><p>Consider the context, source, domain reputation and page behaviour together. A single automated score should not replace human verification.</p>',
'Beginner', 10, 1),
('Social Engineering and Verification', 'social-engineering-and-verification', 'Practise responding to authority pressure, payment requests, credential theft and business email compromise.',
'<h3>Attackers target decisions</h3><p>Social engineering manipulates trust, fear, curiosity or authority. The technical appearance of a message may be convincing, but the requested action can still be unsafe.</p><h3>Use a verification rule</h3><p>High-impact requests involving money, credentials, personal data or system access should be confirmed through an independent channel. Do not use contact details supplied only in the suspicious message.</p><h3>Protect authentication information</h3><p>Passwords, recovery codes and one-time codes should never be shared in response to an unsolicited message. A support worker should not ask for your full password.</p><h3>Business email compromise</h3><p>Attackers may impersonate executives or suppliers to change bank details or request urgent transfers. Organisations should require secondary approval for unusual financial changes.</p><h3>Respond without blame</h3><p>Quick reporting limits harm. A supportive reporting culture helps people disclose mistakes earlier and gives security teams more time to respond.</p>',
'Intermediate', 15, 1),
('Incident Response After a Suspicious Click', 'incident-response-after-click', 'Learn the immediate steps to take after clicking a suspicious link or entering information.',
'<h3>Act quickly but calmly</h3><p>Disconnect from the suspicious page and stop further interaction. Do not continue entering information to test whether the page is genuine.</p><h3>Report the event</h3><p>Tell the relevant IT or security contact what happened, when it occurred and what information was entered. Preserve the message or URL if organisational policy allows it.</p><h3>Protect affected accounts</h3><p>Change the password from a clean device, sign out other sessions and enable multi-factor authentication. If the reused password appears elsewhere, change those accounts too.</p><h3>Check financial exposure</h3><p>Contact the bank or payment provider quickly if financial information or a transfer was involved. Follow official fraud-reporting procedures.</p><h3>Monitor and learn</h3><p>Review account alerts, recent logins and recovery settings. The objective is to contain the incident and improve future controls, not to hide the mistake.</p>',
'Intermediate', 12, 1)
ON DUPLICATE KEY UPDATE title = VALUES(title), description = VALUES(description), content = VALUES(content), difficulty = VALUES(difficulty), estimated_minutes = VALUES(estimated_minutes), is_active = VALUES(is_active);

INSERT INTO quiz_questions (module_id, question, option_a, option_b, option_c, option_d, correct_option, explanation, sort_order)
SELECT id, 'Which part of an email should be checked first when the display name looks familiar?', 'The font used in the message', 'The complete sender email address and domain', 'The number of paragraphs', 'The email signature colour', 'B', 'A display name can be copied. The complete address and domain provide stronger evidence about the sender.', 1 FROM training_modules WHERE slug='recognising-phishing-emails'
UNION ALL SELECT id, 'What is the safest response to an urgent account warning received by email?', 'Click the link immediately', 'Reply with your password', 'Open the official website independently and verify the account', 'Forward the email to friends', 'C', 'Using an independently accessed official channel avoids relying on a possibly malicious link.', 2 FROM training_modules WHERE slug='recognising-phishing-emails'
UNION ALL SELECT id, 'An unexpected invoice contains a macro-enabled document. What should you do?', 'Enable macros to view it', 'Verify the request through a trusted channel before opening it', 'Upload it to a public website', 'Rename the file extension', 'B', 'Unexpected attachments should be verified separately before they are opened or enabled.', 3 FROM training_modules WHERE slug='recognising-phishing-emails'
UNION ALL SELECT id, 'Why is excessive urgency a phishing warning sign?', 'Urgent messages are always illegal', 'It can pressure users to act before checking the request', 'Email servers reject calm messages', 'Only banks use urgent language', 'B', 'Pressure reduces careful checking and is commonly used in social engineering.', 4 FROM training_modules WHERE slug='recognising-phishing-emails'
UNION ALL SELECT id, 'Which action best supports safe reporting?', 'Delete the message without telling anyone', 'Reply to the attacker', 'Use the organisation’s official reporting process', 'Post the email publicly', 'C', 'Official reporting lets security staff investigate and protect other users.', 5 FROM training_modules WHERE slug='recognising-phishing-emails'

UNION ALL SELECT id, 'Does HTTPS prove that a website is legitimate?', 'Yes, always', 'No. It encrypts the connection but malicious sites can also use it', 'Only on mobile devices', 'Only when the page is blue', 'B', 'HTTPS protects data in transit but does not prove who operates the website.', 1 FROM training_modules WHERE slug='safe-url-and-website-checking'
UNION ALL SELECT id, 'What is the safest way to access a bank after receiving an unexpected login link?', 'Use the email link', 'Type the official address or use a trusted bookmark', 'Search social media comments', 'Disable the browser warning', 'B', 'Independent navigation reduces the risk of entering credentials on a fake page.', 2 FROM training_modules WHERE slug='safe-url-and-website-checking'
UNION ALL SELECT id, 'Why can a long subdomain be misleading?', 'It changes the keyboard language', 'It can place a trusted brand name before a different registered domain', 'It prevents encryption', 'It guarantees a government website', 'B', 'Attackers can use brand words in subdomains while controlling a different registered domain.', 3 FROM training_modules WHERE slug='safe-url-and-website-checking'
UNION ALL SELECT id, 'What does a password manager often help detect?', 'The weather', 'Whether credentials are being entered on the saved domain', 'The sender’s handwriting', 'The age of a computer', 'B', 'Password managers normally match credentials to the stored website domain.', 4 FROM training_modules WHERE slug='safe-url-and-website-checking'
UNION ALL SELECT id, 'What should an automated URL risk score be treated as?', 'A final legal judgement', 'One signal that should be combined with context and verification', 'A guarantee of safety', 'A replacement for all security controls', 'B', 'Automated tools can be wrong, so their output should support rather than replace verification.', 5 FROM training_modules WHERE slug='safe-url-and-website-checking'

UNION ALL SELECT id, 'A manager emails an urgent request to buy gift cards. What is the best response?', 'Buy them before the deadline', 'Confirm the request through a known independent channel', 'Send the gift card numbers by email', 'Ignore all future manager messages', 'B', 'Independent verification is appropriate for unusual or high-impact requests.', 1 FROM training_modules WHERE slug='social-engineering-and-verification'
UNION ALL SELECT id, 'Which information should never be shared in response to an unsolicited support message?', 'The public company address', 'A one-time authentication code', 'The support opening hours', 'A public job title', 'B', 'One-time codes can allow an attacker to complete a login or account recovery process.', 2 FROM training_modules WHERE slug='social-engineering-and-verification'
UNION ALL SELECT id, 'What control reduces business email compromise risk for bank-detail changes?', 'A smaller monitor', 'Independent verification and secondary approval', 'Disabling backups', 'Using shorter passwords', 'B', 'Separate approval and verification make fraudulent payment changes harder to complete.', 3 FROM training_modules WHERE slug='social-engineering-and-verification'
UNION ALL SELECT id, 'Why should reporting culture avoid blaming users?', 'Because phishing causes no harm', 'Supportive reporting encourages earlier disclosure and faster containment', 'Because no investigation is needed', 'Because passwords should be public', 'B', 'Early reporting gives the organisation more time to contain a possible incident.', 4 FROM training_modules WHERE slug='social-engineering-and-verification'
UNION ALL SELECT id, 'Which request deserves independent verification?', 'A routine public newsletter', 'An unusual request for money, credentials or access', 'A calendar reminder you created', 'A saved local document', 'B', 'High-impact and unusual requests should be verified through a trusted channel.', 5 FROM training_modules WHERE slug='social-engineering-and-verification'

UNION ALL SELECT id, 'What should you do immediately after realising you entered a password on a suspicious page?', 'Continue testing the page', 'Change the password from a clean device and report the incident', 'Post the password online', 'Wait several weeks', 'B', 'Fast reporting and credential changes reduce the time available to an attacker.', 1 FROM training_modules WHERE slug='incident-response-after-click'
UNION ALL SELECT id, 'Why should reused passwords be changed on other accounts?', 'The font may change', 'The attacker may try the same credentials elsewhere', 'It improves internet speed', 'It deletes browser history', 'B', 'Credential stuffing uses stolen username and password combinations across multiple services.', 2 FROM training_modules WHERE slug='incident-response-after-click'
UNION ALL SELECT id, 'What information is useful when reporting a suspicious click?', 'Only your favourite colour', 'What happened, when it happened and what information was entered', 'An unrelated website list', 'No details at all', 'B', 'Specific timing and exposure details help responders assess and contain the incident.', 3 FROM training_modules WHERE slug='incident-response-after-click'
UNION ALL SELECT id, 'What should be done if payment information was exposed?', 'Use the suspicious page again', 'Contact the bank or payment provider through official channels', 'Delete the banking app permanently', 'Share the incident publicly before reporting it', 'B', 'Financial providers can monitor, block or investigate suspected fraud when contacted quickly.', 4 FROM training_modules WHERE slug='incident-response-after-click'
UNION ALL SELECT id, 'What is the purpose of reviewing recent logins after an incident?', 'To change the screen colour', 'To identify unauthorised access or account changes', 'To increase email storage', 'To hide the incident', 'B', 'Login and recovery records can reveal whether an attacker accessed or altered the account.', 5 FROM training_modules WHERE slug='incident-response-after-click';

SET FOREIGN_KEY_CHECKS = 1;

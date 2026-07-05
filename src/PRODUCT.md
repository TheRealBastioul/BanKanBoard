# Kanban CMS Project Handoff

## 1. Database Architecture

```mermaid
erDiagram
    cms_users {
        int id PK
        varchar username
        varchar email
        tinyint email_verified
        varchar password_hash
        varchar totp_secret
        tinyint totp_enabled
        tinyint is_site_owner
        enum approval_status
        timestamp created_at
    }

    site_settings {
        int id PK
        tinyint require_account_approval
        timestamp updated_at
    }

    email_verification_codes {
        int id PK
        int user_id FK
        varchar code_hash
        timestamp expires_at
        tinyint used
        timestamp created_at
    }

    boards {
        int id PK
        varchar name
        varchar description
        tinyint is_public
        tinyint is_default
        int board_master_user_id FK
        timestamp created_at
        timestamp updated_at
    }

    board_members {
        int id PK
        int board_id FK
        int user_id FK
        enum role
        timestamp created_at
    }

    columns_table {
        int id PK
        int board_id FK
        varchar name
        int position
        timestamp created_at
    }

    projects {
        int id PK
        int board_id FK
        varchar name
        varchar text_color
        varchar bg_color
        timestamp created_at
    }

    categories {
        int id PK
        int board_id FK
        varchar name
        varchar text_color
        varchar bg_color
        timestamp created_at
    }

    cards {
        int id PK
        int column_id FK
        int project_id FK
        int owner_user_id FK
        varchar title
        date created_date
        date due_date
        varchar priority_color
        text description
        int position
        timestamp created_at
        timestamp updated_at
    }

    card_categories {
        int card_id FK
        int category_id FK
    }

    checklist_items {
        int id PK
        int card_id FK
        varchar content
        tinyint is_checked
        int position
        timestamp created_at
    }

    card_permissions {
        int id PK
        int card_id FK
        int user_id FK
        int granted_by_user_id FK
        timestamp created_at
    }

    trusted_devices {
        int id PK
        int user_id FK
        varchar device_token_hash
        timestamp expires_at
        timestamp created_at
    }

    login_attempts {
        int id PK
        int user_id FK
        varchar username_attempted
        varchar ip_address
        tinyint success
        varchar failure_reason
        timestamp created_at
    }

    application_log {
        int id PK
        int user_id FK
        int board_id FK
        varchar action
        text details
        timestamp created_at
    }

    board_themes {
        int id PK
        int board_id FK
        varchar background_color
        varchar border_color
        varchar text_color
        varchar font_family
        timestamp updated_at
    }

    column_theme_overrides {
        int id PK
        int column_id FK
        varchar background_color
        varchar border_color
        varchar text_color
        timestamp updated_at
    }

    card_theme_overrides {
        int id PK
        int card_id FK
        varchar background_color
        varchar border_color
        varchar border_style
        int border_radius
        int shadow_offset_x
        int shadow_offset_y
        varchar shadow_color
        varchar text_color
        varchar font_family
        int font_size
        varchar text_decoration
        varchar text_transform
        decimal letter_spacing
        timestamp updated_at
    }

    theme_templates {
        int id PK
        int user_id FK
        varchar name
        varchar background_color
        varchar border_color
        varchar text_color
        timestamp created_at
    }

    board_history {
        int id PK
        int board_id FK
        int user_id FK
        longtext snapshot
        timestamp created_at
    }

    drafts {
        int id PK
        int user_id FK
        int board_id FK
        enum entity_type
        int entity_id
        longtext draft_data
        timestamp updated_at
    }

    cms_users ||--o{ email_verification_codes : "has"
    cms_users ||--o{ board_members : "joins"
    cms_users ||--o{ boards : "manages as board_master"
    cms_users ||--o{ cards : "owns"
    cms_users ||--o{ card_permissions : "granted to"
    cms_users ||--o{ trusted_devices : "has"
    cms_users ||--o{ login_attempts : "attempts"
    cms_users ||--o{ application_log : "logged for"
    cms_users ||--o{ theme_templates : "creates"
    cms_users ||--o{ board_history : "recorded by"
    cms_users ||--o{ drafts : "owns"

    boards ||--o{ board_members : "has"
    boards ||--o{ columns_table : "has"
    boards ||--o{ projects : "has"
    boards ||--o{ categories : "has"
    boards ||--o{ board_themes : "has"
    boards ||--o{ board_history : "has"
    boards ||--o{ drafts : "has"
    boards ||--o{ application_log : "logged for"

    columns_table ||--o{ cards : "contains"
    columns_table ||--o{ column_theme_overrides : "has"

    cards ||--o{ card_categories : "tagged with"
    cards ||--o{ checklist_items : "has"
    cards ||--o{ card_permissions : "has"
    cards ||--o{ card_theme_overrides : "has"
    projects ||--o{ cards : "assigned to"
    categories ||--o{ card_categories : "used in"
```

## 2. PHP File and Component Architecture

```mermaid
graph TD
    subgraph Config
        CFG[config.php]
    end

    subgraph SharedIncludes
        AUTH[auth_check.php]
        CSRF[csrf.php]
        EMAIL[email.php]
        TOTP[totp.php]
        BOARDDATA[board_data.php]
        THEMEDATA[theme_data.php]
    end

    subgraph Components
        CARDMODAL[card_modal.php]
        COLUMNMODAL[column_modal.php]
        TEMPLATEPANEL[template_panel.php]
        HISTORYPANEL[history_panel.php]
    end

    subgraph AuthPages
        REGISTER[register.php]
        LOGIN[login.php]
        VERIFYEMAIL[verify_email.php]
        TOTPSETUP[totp_setup.php]
        VERIFYTOTP[verify_totp.php]
        LOGOUT[logout.php]
    end

    subgraph SetupScripts
        SETUP[setup.php]
        MIGRATE[migrate_001.php]
    end

    subgraph AppPages
        DASHBOARD[dashboard.php]
        CREATEBOARD[create_board.php]
        BOARD[board.php]
        CARDDETAIL[card_detail.php]
    end

    subgraph AjaxEndpoints
        CARDACTIONS[card_actions.php]
        COLUMNACTIONS[column_actions.php]
        CATEGORYACTIONS[category_actions.php]
        PROJECTACTIONS[project_actions.php]
        THEMEACTIONS[theme_actions.php]
    end

    REGISTER --> CFG
    REGISTER --> CSRF
    LOGIN --> CFG
    LOGIN --> CSRF
    LOGIN --> EMAIL
    VERIFYEMAIL --> CFG
    VERIFYEMAIL --> CSRF
    VERIFYEMAIL --> EMAIL
    TOTPSETUP --> CFG
    TOTPSETUP --> CSRF
    TOTPSETUP --> TOTP
    VERIFYTOTP --> CFG
    VERIFYTOTP --> CSRF
    VERIFYTOTP --> TOTP

    SETUP --> CFG
    MIGRATE --> CFG

    DASHBOARD --> CFG
    DASHBOARD --> AUTH

    CREATEBOARD --> CFG
    CREATEBOARD --> AUTH
    CREATEBOARD --> CSRF

    BOARD --> CFG
    BOARD --> AUTH
    BOARD --> CSRF
    BOARD --> BOARDDATA
    BOARD --> THEMEDATA
    BOARD --> CARDMODAL
    BOARD --> COLUMNMODAL
    BOARD --> TEMPLATEPANEL
    BOARD --> HISTORYPANEL

    CARDDETAIL --> CFG
    CARDDETAIL --> AUTH
    CARDDETAIL --> BOARDDATA
    CARDDETAIL --> THEMEDATA

    CARDACTIONS --> CFG
    CARDACTIONS --> AUTH
    CARDACTIONS --> CSRF
    CARDACTIONS --> BOARDDATA

    COLUMNACTIONS --> CFG
    COLUMNACTIONS --> AUTH
    COLUMNACTIONS --> CSRF
    COLUMNACTIONS --> BOARDDATA

    CATEGORYACTIONS --> CFG
    CATEGORYACTIONS --> AUTH
    CATEGORYACTIONS --> CSRF
    CATEGORYACTIONS --> BOARDDATA

    PROJECTACTIONS --> CFG
    PROJECTACTIONS --> AUTH
    PROJECTACTIONS --> CSRF
    PROJECTACTIONS --> BOARDDATA

    THEMEACTIONS --> CFG
    THEMEACTIONS --> AUTH
    THEMEACTIONS --> CSRF
    THEMEACTIONS --> BOARDDATA

    CARDMODAL --> CARDACTIONS
    CARDMODAL --> THEMEACTIONS
    CARDMODAL --> CATEGORYACTIONS
    CARDMODAL --> PROJECTACTIONS
    COLUMNMODAL --> COLUMNACTIONS
    COLUMNMODAL --> THEMEACTIONS
    BOARD --> COLUMNACTIONS
    BOARD --> CARDACTIONS
```

## 3. Directory Structure

```
project-root/
├── config.php
├── config.example.php
├── setup.php
├── migrate_001.php
├── install.lock
├── migrate_001.lock
├── email_log.txt
├── docker-compose.yml
├── .gitignore
├── register.php
├── login.php
├── logout.php
├── verify_email.php
├── totp_setup.php
├── verify_totp.php
├── dashboard.php
├── create_board.php
├── board.php
├── card_detail.php
├── card_actions.php
├── column_actions.php
├── category_actions.php
├── project_actions.php
├── theme_actions.php
├── includes/
│   ├── auth_check.php
│   ├── csrf.php
│   ├── email.php
│   ├── totp.php
│   ├── board_data.php
│   └── theme_data.php
└── components/
    ├── card_modal.php
    ├── column_modal.php
    ├── template_panel.php
    └── history_panel.php
```

## 4. Features and Requirements

**Authentication and Account Management**
- User registration with username, email, and password
- Username restricted to letters, numbers, and underscores, 3 to 50 characters
- Password minimum length enforced from config
- Optional hCaptcha verification on registration
- Account approval workflow, either auto approve or require admin approval based on site setting
- Setup key field grants automatic site owner status and approval on registration
- Login with lockout after a configured number of failed attempts within a time window
- Login attempt logging with success, failure reason, username, and IP address
- Email based verification code sent on first login, logged to file or sent by real email depending on config
- TOTP based two factor authentication setup with QR code enrollment
- TOTP verification on login for accounts with 2FA enabled
- Trusted device cookie to skip TOTP for a configured number of days
- Logout that fully destroys the session and cookie

**Board Management**
- Create a board with a name and description
- Creator is automatically assigned as board master
- Dashboard listing all boards the user belongs to
- Board search by name
- Board sorting by last updated, name, or board master
- Tile view and list view toggle for the board list
- Board membership with roles: board master, admin, content manager, team member

**Column Management**
- Add a column to a board
- Rename a column
- Delete a column and its cards
- Reorder columns by drag and drop
- Per column background, border, and text color styling set at creation

**Card Management**
- Add a card to a column with title and due date
- Edit card title, due date, description, project, and categories
- Assign or clear card ownership
- Team members can claim an unowned card or release their own card
- Delete a card
- Reorder cards within a column or move between columns by drag and drop
- Priority color indicator per card
- Checklist items per card with add, toggle complete, and delete
- Card detail view showing dates, owner, tags, description, and checklist

**Categories and Projects**
- Case insensitive find or create for both categories and projects, scoped per board
- Autocomplete search while typing a category or project name
- Shared color per category or project across every card using it
- Color editing through a swatch popover
- One project per card, many categories per card

**Theming and Styling**
- Per card style override: background color, border color, border style, border radius, shadow offset and color, text color, font family, font size, text decoration, text transform, letter spacing
- Font family limited to a fixed set of Google Fonts
- Per column style override: background color, border color, text color
- Live style preview while editing card colors

**Roles and Permissions**
- Board master, admin, and content manager can delete any column and any card
- Team member can only delete cards they own
- Team member can only claim or release card ownership, not assign to others
- Board master, admin, and content manager can assign card ownership to any board member or clear it

**Security**
- CSRF token required on all form submissions and AJAX actions
- Password hashing with password_hash and password_verify
- Session based authentication gate on every protected page
- Hex color validation on all color inputs before saving


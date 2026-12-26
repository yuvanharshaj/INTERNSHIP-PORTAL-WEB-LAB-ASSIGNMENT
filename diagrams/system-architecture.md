# InternLaunch — System Architecture Diagrams

This document contains Mermaid diagrams describing the InternLaunch internship
application portal. Render them with any Mermaid-compatible viewer
(GitHub, GitLab, VS Code Mermaid plugin, Obsidian, etc.).

---

## 1. Data Flow Diagram

```mermaid
flowchart TD
    subgraph Client["Applicant Browser"]
        H["index.php<br/>Home & Role Cards"]
        A["apply.php<br/>4-Step Wizard"]
    end

    subgraph App["InternLaunch Application (PHP 8)"]
        P["process.php<br/>Server Processor"]
        CF["includes/functions.php<br/>Validation & Security"]
        DB["includes/db.php<br/>SQLite PDO Connection"]
    end

    subgraph Storage["Persistent Storage"]
        SQL[("database/<br/>internlaunch.sqlite")]
        UP["uploads/<br/>Resumes (Random Hex Names)"]
    end

    subgraph Output["Private Token Pages (32-hex token)"]
        C["confirmation.php?t=TOKEN"]
        MR["my-resume.php?t=TOKEN"]
        MB["my-biodata.php?t=TOKEN"]
    end

    subgraph Tools["Developer Tools"]
        T["tools/show_db.py<br/>Read-Only SQLite CLI"]
    end

    H -->|"GET ?role="| A
    A -->|"POST + CSRF + Honeypot<br/>+ Resume File"| P
    P -->|"finfo MIME + Magic Bytes"| UP
    P -->|"PDO Prepared Statements<br/>Atomic Transaction"| SQL
    P -->|"HTTP 303 PRG Redirect"| C
    C --> MR
    C --> MB
    T -.->|"mode=ro<br/>read-only"| SQL

    style Client fill:#f9f,stroke:#333,stroke-width:2px
    style App fill:#bbf,stroke:#333,stroke-width:2px
    style Storage fill:#bfb,stroke:#333,stroke-width:2px
    style Output fill:#fbb,stroke:#333,stroke-width:2px
    style Tools fill:#fbf,stroke:#333,stroke-width:2px
```

---

## 2. Database Schema (Entity Relationship)

```mermaid
erDiagram
    APPLICATIONS ||--o{ APPLICATION_PROJECTS : "has 1..5"

    APPLICATIONS {
        int id PK
        text application_code UK "INT-2026-0001"
        text access_token UK "32-hex random"
        text full_name
        text email
        text phone
        text dob
        text gender
        text city
        text linkedin_url
        text github_url
        text degree
        text college
        text branch
        text year_semester
        text score_type
        real score_value
        real twelfth_percent
        real tenth_percent
        text interests_json
        text preferred_role
        text preferred_duration
        text preferred_mode
        text skills_tags
        text motivation
        text resume_original_name
        text resume_stored_name
        text resume_mime
        int resume_size
        int declaration_accepted
        text created_at
    }

    APPLICATION_PROJECTS {
        int id PK
        int application_id FK "ON DELETE CASCADE"
        text title
        text tech_stack
        text description
        text project_url
    }
```

---

## 3. Page / Component Map

```mermaid
graph LR
    subgraph PublicWeb["public/ — Web Entry Points"]
        I["index.php (Home)"]
        Ap["apply.php (Wizard)"]
        Pr["process.php (Processor)"]
        C["confirmation.php?t=TOKEN"]
        R["my-resume.php?t=TOKEN"]
        B["my-biodata.php?t=TOKEN"]
        F["404.php (Branded 404)"]
        H["health.php (JSON Health)"]
    end

    subgraph Shared["includes/ — Shared PHP"]
        HD["header.php"]
        FT["footer.php"]
        FN["functions.php"]
        DB["db.php"]
    end

    subgraph Assets["public/assets/ — Frontend"]
        CSS["css/style.css"]
        JS["js/{app,validation,motion}.js"]
        IMG["img/favicon.svg"]
    end

    subgraph Config["Root Config"]
        RT["router.php"]
        HT[".htaccess"]
        DF["Dockerfile"]
        RY["render.yaml"]
    end

    subgraph Docs["docs/ & diagrams/"]
        CW["CODE_WALKTHROUGH.md"]
        VN["VIVA_NOTES.md"]
        PR["PROJECT_REPORT.md"]
        DS["DEMO_SCRIPT.md"]
        SS["SUBMISSION_SHEET_CONTENT.md"]
    end

    I --> Ap
    Ap --> Pr
    Pr --> C
    C --> R
    C --> B
    Ap -.-> HD & FT
    I -.-> HD & FT
    RT -.-> I & F
    CSS -.-> HD
    JS -.-> FT
```

---

## 4. Security Layers

```mermaid
flowchart LR
    subgraph L1["L1 — Transport & Network"]
        HTTPS["HTTPS / Render Proxy"]
        COOP["COOP / COEP-like headers"]
        CSP["Content-Security-Policy"]
    end

    subgraph L2["L2 — Application (PHP)"]
        CSRF["CSRF token + hash_equals()"]
        HONEY["Honeypot field"]
        ESC["e() output escaping (XSS)"]
        PREP["PDO prepared statements (SQLi)"]
    end

    subgraph L3["L3 — File Upload"]
        UPLD["is_uploaded_file()"]
        EXT["Extension whitelist (.pdf/.doc/.docx)"]
        MIME["finfo MIME detection"]
        MAGIC["Magic-byte / ZIP signature"]
        RAND["Random 32-hex stored name"]
    end

    subgraph L4["L4 — Storage & Privacy"]
        HTACCESS[".htaccess denies direct access"]
        TOKEN["Unguessable 32-hex access_token"]
        NOINDEX["noindex / no-store headers"]
        RO["show_db.py mode=ro read-only"]
    end

    L1 --> L2 --> L3 --> L4
    style L1 fill:#e3f2fd
    style L2 fill:#fff3e0
    style L3 fill:#e8f5e9
    style L4 fill:#fce4ec
```

---

## 5. Request Lifecycle (Submission → Confirmation)

```mermaid
sequenceDiagram
    participant U as Applicant
    participant A as apply.php
    participant P as process.php
    participant S as SQLite
    participant F as uploads/
    participant C as confirmation.php

    U->>A: Fill 4-step form + resume
    A->>P: POST + CSRF + honeypot + file
    P->>P: Validate all fields (server-side)
    P->>P: Verify resume MIME + magic bytes
    P->>F: Store resume under random hex name
    P->>S: INSERT application + projects (1 transaction)
    S-->>P: application_id
    P->>P: Generate 32-hex access_token
    P->>U: HTTP 303 redirect to confirmation.php?t=TOKEN
    U->>C: GET ?t=TOKEN
    C->>S: fetch_application_by_token(TOKEN)
    S-->>C: Application row (or null -> 404)
    C-->>U: Private acknowledgement + Resume/Bio-Data links
```

---

## 6. Deployment Architecture

```mermaid
flowchart TB
    GH["GitHub Repository<br/>yuvanharshaj/<br/>INTERNSHIP-PORTAL-WEB-LAB-ASSIGNMENT"]
    RB["Render Blueprint<br/>render.yaml"]
    DF["Dockerfile<br/>php:8.2-apache"]
    SV["Render Web Service<br/>Free Tier"]
    PT["$PORT (injected by Render)"]
    DBV["database/<br/>internlaunch.sqlite<br/>(ephemeral on free tier)"]
    UPV["uploads/<br/>(ephemeral on free tier)"]

    GH -->|"git push"| RB
    RB -->|"builds image"| DF
    DF -->|"runs container"| SV
    SV -->|"listens on $PORT"| PT
    SV -.->|"auto-creates on first request"| DBV
    SV -.->|"auto-creates on first request"| UPV

    style GH fill:#f9f
    style SV fill:#bfb
    style DBV fill:#fbb,stroke-dasharray: 5 5
    style UPV fill:#fbb,stroke-dasharray: 5 5
```

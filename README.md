<p align="center">
  <img src="https://centralcorp.github.io/img/panel.png" alt="CentralCorp Minecraft Launcher Panel logo" width="720">
</p>

# CentralCorp Panel v2

**CentralCorp Panel v2** is the free, self-hosted **Laravel 11** web administration panel for **[CentralCorp Launcher](https://github.com/CentralCorp/CentralCorp-Launcher)**. Manage multiple Minecraft instances, loaders, mods, CurseForge modpacks, Cloudflare R2 CDN sync, UI Studio themes, player authentication, Auth-Guard security, RBAC/2FA, and anonymized crash logs from one clean web interface.

<p align="center">
  <a href="https://github.com/CentralCorp/centralpanel-v2/releases"><img src="https://img.shields.io/github/v/release/CentralCorp/centralpanel-v2?include_prereleases&label=release" alt="Latest release"></a>
  <a href="https://github.com/CentralCorp/centralpanel-v2/actions"><img src="https://img.shields.io/github/actions/workflow/status/CentralCorp/centralpanel-v2/tests.yml?branch=v2-opti&label=CI" alt="CI status"></a>
  <a href="https://centralcorp.github.io/en/"><img src="https://img.shields.io/badge/docs-centralcorp.github.io-0ea5e9.svg" alt="Documentation"></a>
  <a href="https://discord.gg/VCmNXHvf77"><img src="https://img.shields.io/badge/Discord-Join%20Server-5865F2.svg?logo=discord&logoColor=white" alt="Discord"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-PolyForm%20Noncommercial%201.0.0-3451b2.svg" alt="License"></a>
</p>

<p align="center">
  <strong><a href="https://centralcorp.github.io/en/">Documentation</a></strong> ·
  <strong><a href="https://centralcorp.github.io/en/install/step3">Installation Guide</a></strong> ·
  <strong><a href="https://centralcorp.github.io/en/minecraft-launcher-panel">Panel vs Azuriom Plugin</a></strong> ·
  <strong><a href="https://discord.gg/VCmNXHvf77">Discord Support</a></strong>
</p>

![CentralCorp Panel v2 dashboard](https://centralcorp.github.io/img/v2/en/panel-dashboard.webp)

---

## Features

- **Multi-Instance Management** — Create isolated Minecraft instances with custom icons, banners, linked servers, auto-connect, and per-instance **Auth-Guard** overrides.
- **Full Mod Loader Support** — Configure **Vanilla**, **Forge**, **Fabric**, **LegacyFabric** (MC ≤ `1.13.2`), **NeoForge**, and **Quilt**, plus RAM limits, embedded Java, strict file verification, and JVM/game arguments.
- **Azuriom, Microsoft & Hybrid Auth** — Supports **Microsoft** standalone (with built-in players, roles, currency, bans & external Bearer API), **Azuriom** (via [API-Extender](https://market.azuriom.com/resources/167)), or **Hybrid** mode.
- **Built-in File Manager & `Ignore` Explorer** — Upload mods/configs directly inside the panel (no external plugin needed) and toggle ignored paths with a visual file browser.
- **CurseForge Manager** — Search and install individual mods (with exact version selection) or large 400+ modpacks via chunked installs, Murmur2 fingerprint reconciliation, and one-click updates.
- **Cloudflare R2 CDN** — Differential parallel uploads and real-time orphan purge to offload player downloads to R2's free egress tier.
- **UI Studio 1:1** — Canva-style visual editor with live launcher preview (`980×552`, `1280×720`, `1920×1080`), Lucide icons, Google Fonts, hover/active styling, static pages, 5-language overrides, and JSON preset import/export.
- **Whitelist & Maintenance (Global + Per-Instance)** — Select **registered Microsoft players**, Azuriom users, panel/Azuriom roles, or add manual entries for both instance and global rules.
- **Cryptographic Security ([Auth-Guard](https://github.com/CentralCorp/centralcorp-auth-guard))** — Ed25519 signing keys, rotation with grace periods, scoped server tokens (`cc_ag_...`), minimum launcher version enforcement, build manifests, and Hybrid username collision blocking (default mode: **`strict`**).
- **Panel RBAC, 2FA & Audit Logs** — Granular roles/permissions, mandatory or optional TOTP 2FA (Google/Microsoft Authenticator + recovery codes), and admin audit logs with click-to-reveal IPs and auto-purge retention.
- **Anonymized Player Crash Logs** — Receives redacted launcher/game logs tagged with unique support IDs (`CC-XXXX-XXXX`) for instant Discord troubleshooting.
- **Discord Rich Presence & Built-in News** — Global and per-instance RPC settings with `{instance}` placeholders, plus integrated launcher news management.
- **SQLite or MySQL / MariaDB** — Ready out of the box with **SQLite** (MySQL/MariaDB recommended for long-term production deployments).
- **5 Languages** — Full localization across **English**, **French**, **Spanish**, **German**, and **Russian**.

## Preview

| UI Studio (1:1 Live Preview) | Auth-Guard Security |
| --- | --- |
| ![UI Studio](https://centralcorp.github.io/img/v2/en/panel-ui-studio.webp) | ![Auth-Guard](https://centralcorp.github.io/img/v2/en/panel-auth-guard.webp) |

| Whitelist & Microsoft Players | CurseForge Manager | Cloudflare R2 CDN |
| --- | --- | --- |
| ![Whitelist](https://centralcorp.github.io/img/v2/en/panel-whitelist.webp) | ![CurseForge](https://centralcorp.github.io/img/v2/en/panel-curseforge.webp) | ![Cloudflare R2](https://centralcorp.github.io/img/v2/en/panel-cdn.webp) |

## Installation & Documentation

The easiest way to deploy CentralCorp Panel v2 is with **[CentralCorp Installer](https://github.com/CentralCorp/Installer/releases/latest)** on any PHP 8.2+ web host:

- **[Step-by-Step Panel Installation](https://centralcorp.github.io/en/install/step3)** — Installer wizard, SQLite/MySQL setup, admin account, and optional Azuriom plugins (**[API-Extender](https://market.azuriom.com/resources/167)**, **[Skin API](https://market.azuriom.com/resources/18)**, **[Skin3D Viewer](https://market.azuriom.com/resources/148)**).
- **[Full Feature Guides](https://centralcorp.github.io/en/install/step4)** — Instances, Loaders, Ignore, Whitelist, Maintenance, UI Studio, CurseForge, R2 CDN, and Auth-Guard.
- **[Discord Community & Support](https://discord.gg/VCmNXHvf77)** — get help and stay updated.

### Local Development & Tests

```bash
composer install
npm install && npm run build
php artisan test
```

## CentralCorp Ecosystem

| Project | Description |
| --- | --- |
| **[CentralCorp Launcher](https://github.com/CentralCorp/CentralCorp-Launcher)** | Desktop player application (Tauri v2 + Rust) |
| **[minecraft-rust-core](https://github.com/CentralCorp/minecraft-rust-core)** | Async Rust launch, download, loader & auth engine |
| **[CentralCorp Panel v2](https://github.com/CentralCorp/centralpanel-v2)** | This free self-hosted Laravel 11 web panel |
| **[Azuriom Panel Plugin](https://market.azuriom.com/resources/163)** | Native Azuriom 1.1+ plugin *(available on Azuriom Market)* |
| **[CentralCorp Auth-Guard](https://github.com/CentralCorp/centralcorp-auth-guard)** | Anti-bypass mods & plugins (`1.7.10`–`26.x`) |
| **[CentralCorp Installer](https://github.com/CentralCorp/Installer)** | Automated Vue.js + PHP web panel installer |
| **[Documentation](https://centralcorp.github.io/en/)** | Multilingual guides & tutorials (EN/FR/ES/DE/RU) |

## License

CentralCorp Panel v2 is distributed under the **[PolyForm Noncommercial License 1.0.0](LICENSE)** with a separate **[Game Server Additional Permission](ADDITIONAL-PERMISSIONS.md)** granted by CentralCorp:

- ✅ Allowed: operating a free-to-access Minecraft / game server, even with a store, paid ranks, cosmetics, or donations.
- ✅ Allowed: distributing the compiled launcher free of charge to players of that server.
- ❌ Forbidden: selling, reselling, renting, directly monetizing, or offering as a paid SaaS the software or any fork/derivative version.

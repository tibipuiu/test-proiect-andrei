# ZME Editorial Desk

ZME Editorial Desk is a lightweight WordPress plugin for managing editorial assignments inside WordPress. It replaces a simple Google Docs assignment/comment workflow with private WordPress admin screens for tasks, notes, internal comments, activity history, and email notifications.

## Features

- Private `zme_assignment` custom post type.
- Editorial Desk admin menu with All Assignments, My Assignments, New Assignment, and Settings.
- Assignment fields for related post, assigned user, type, status, priority, deadline, and internal notes.
- Internal comment thread stored in assignment meta and visible only in wp-admin.
- Activity log for creation, assignment changes, status changes, priority changes, deadline changes, related post changes, comments, and completion.
- Plain-text email notifications for assignment creation, key updates, and comments.
- Post edit screen meta box showing assignments linked to that article.
- Dashboard widget for editors and assigned users.
- Settings for notifications, default priority, due-soon window, author/contributor access, and future overdue reminders.

## Installation

1. Copy the `zme-editorial-desk` folder into `wp-content/plugins/`.
2. In WordPress admin, go to Plugins and activate **ZME Editorial Desk**.
3. Open **Editorial Desk > Settings** and review notification and access settings.

## Usage

Editors and administrators can create assignments from **Editorial Desk > New Assignment**. Each assignment can be linked to an existing post or draft, assigned to a WordPress user, given a type/status/priority/deadline, and updated with internal notes.

Assigned users can open **Editorial Desk > My Assignments** to see their own open, due-soon, overdue, and recently completed work. If enabled in settings, authors and contributors can view and comment on their own assignments.

On a post edit screen, the **Editorial Assignments** meta box lists assignments linked to that post and provides a shortcut to create a new linked assignment.

## Security Notes

- Assignments are private and not publicly queryable.
- The plugin does not expose public REST endpoints.
- Form submissions use WordPress nonces.
- Inputs are sanitized and output is escaped.
- Editors/admins can manage all assignments.
- Authors/contributors can only view or comment on their own assignments when enabled in settings.

## MVP Scope

Due-soon and overdue reminder settings are included for future WP-Cron reminders, but the MVP only sends immediate notifications for assignment creation, assignment updates, and new comments.

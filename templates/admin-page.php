<?php
if (!defined('ABSPATH')) {
    exit;
}
$sodl_readme_kses = [
    'h2' => ['style' => []], 'h3' => [], 'ul' => ['style' => []],
    'li' => [], 'br' => [], 'p' => ['style' => []],
];
?>
<div class="wrap svf-settings-page">

  <div class="svf-settings-header">
    <div class="svf-settings-header__title">
      <h1><?php echo esc_html__('seljeDrive Document Library for OneDrive', 'seljedrive-document-library-for-onedrive'); ?></h1>
      <div class="svf-settings-header__subtitle">
        <?php echo esc_html__('Connect a OneDrive folder as an embedded document library via shortcode.', 'seljedrive-document-library-for-onedrive'); ?>
      </div>
    </div>
    <div class="svf-settings-header__meta">
      <span class="svf-version"><?php echo esc_html($plugin_version); ?></span>
      <a class="button button-secondary svf-donate-button sodl-donate-button"
         href="<?php echo esc_url($donation_url); ?>"
         target="_blank" rel="noopener noreferrer">
        <?php echo esc_html__('Donate', 'seljedrive-document-library-for-onedrive'); ?>
      </a>
    </div>
  </div>

  <?php if ($notice !== '') : ?>
    <div class="notice notice-<?php echo esc_attr($notice_type); ?> is-dismissible">
      <p><?php echo esc_html($notice); ?></p>
    </div>
  <?php endif; ?>

  <?php if (!empty($show_salt_warning)) : ?>
    <div class="notice notice-error">
      <p><strong><?php echo esc_html__('seljeDrive: WordPress security keys have changed.', 'seljedrive-document-library-for-onedrive'); ?></strong>
      <?php echo esc_html__('The encrypted client secret can no longer be decrypted. Please re-enter your client secret value and click Save, then reconnect to Microsoft.', 'seljedrive-document-library-for-onedrive'); ?></p>
    </div>
  <?php endif; ?>

  <?php if (!empty($show_token_error)) : ?>
    <div class="notice notice-warning">
      <p><strong><?php echo esc_html__('seljeDrive: Microsoft connection has expired or been revoked.', 'seljedrive-document-library-for-onedrive'); ?></strong>
      <?php echo esc_html__('Document libraries will not load until you reconnect. Click Disconnect, then Connect Microsoft again.', 'seljedrive-document-library-for-onedrive'); ?></p>
    </div>
  <?php endif; ?>

  <div class="svf-settings-layout">

    <div class="svf-settings-main">

      <div class="svf-settings-card" style="margin-bottom:16px">
        <h2 style="margin-top:0"><?php echo esc_html__('Microsoft OAuth', 'seljedrive-document-library-for-onedrive'); ?></h2>

        <form method="post">
          <?php wp_nonce_field('sodl_settings'); ?>
          <input type="hidden" name="sodl_action" value="save_app" />
          <table class="form-table" role="presentation">
            <tr>
              <th scope="row">
                <label for="sodl_client_id">
                  <?php echo esc_html__('Client ID', 'seljedrive-document-library-for-onedrive'); ?>
                  <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('The Application (client) ID from your Azure App Registration. It is a GUID found in Azure Portal → App registrations → your app → Overview.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
                </label>
              </th>
              <td>
                <input id="sodl_client_id" name="client_id" type="text" class="regular-text"
                       value="<?php echo esc_attr($client_id); ?>" />
                <p class="description"><?php echo esc_html__('Application (client) ID from your Azure App Registration (a GUID).', 'seljedrive-document-library-for-onedrive'); ?></p>
              </td>
            </tr>
            <tr>
              <th scope="row">
                <label for="sodl_client_secret">
                  <?php echo esc_html__('Client secret value', 'seljedrive-document-library-for-onedrive'); ?>
                  <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('Paste the client secret VALUE from Azure Portal → Certificates & secrets. Leave blank to keep the existing secret. Do not paste the Secret ID here.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
                </label>
              </th>
              <td>
                <input id="sodl_client_secret" name="client_secret" type="password" class="regular-text"
                       value=""
                       autocomplete="new-password" />
                <p class="description"><?php echo esc_html__('Leave blank to keep the existing secret. Paste the secret VALUE — not the Secret ID.', 'seljedrive-document-library-for-onedrive'); ?></p>
              </td>
            </tr>
          </table>
          <?php submit_button(__('Save', 'seljedrive-document-library-for-onedrive'), 'primary', 'submit', true); ?>
        </form>

        <p>
          <strong><?php echo esc_html__('Redirect URI:', 'seljedrive-document-library-for-onedrive'); ?></strong>
          <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('Copy this URL and add it as a Redirect URI (Platform: Web) in your Azure App Registration. Required for the OAuth login flow to work.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
          <code><?php echo esc_html($oauth_redirect_uri); ?></code>
          <button type="button" class="button sodl-copy-shortcode" data-shortcode="<?php echo esc_attr($oauth_redirect_uri); ?>" title="<?php echo esc_attr($copy_label); ?>" style="margin-left:8px">
            <?php echo esc_html($copy_label); ?>
          </button>
        </p>

        <?php if ($connected) : ?>
          <p>
            <?php echo esc_html__('Status:', 'seljedrive-document-library-for-onedrive'); ?>
            <strong><?php echo esc_html__('Connected', 'seljedrive-document-library-for-onedrive'); ?></strong>
          </p>
          <form method="post" style="display:inline-block">
            <?php wp_nonce_field('sodl_settings'); ?>
            <input type="hidden" name="sodl_action" value="disconnect" />
            <?php submit_button(__('Disconnect', 'seljedrive-document-library-for-onedrive'), 'secondary', 'submit', false); ?>
          </form>
        <?php else : ?>
          <p>
            <?php echo esc_html__('Status:', 'seljedrive-document-library-for-onedrive'); ?>
            <strong><?php echo esc_html__('Not connected', 'seljedrive-document-library-for-onedrive'); ?></strong>
          </p>
          <?php if (!empty($can_connect)) : ?>
            <a class="button button-primary" href="<?php echo esc_url($connect_url); ?>">
              <?php echo esc_html__('Connect Microsoft', 'seljedrive-document-library-for-onedrive'); ?>
            </a>
          <?php else : ?>
            <button type="button" class="button button-primary" disabled="disabled">
              <?php echo esc_html__('Connect Microsoft', 'seljedrive-document-library-for-onedrive'); ?>
            </button>
            <p class="description" style="margin-top:8px">
              <?php if (!empty($cred_errors) && in_array('client_id', $cred_errors, true)) : ?>
                <?php echo esc_html__('Client ID must be the Application (client) ID (a GUID).', 'seljedrive-document-library-for-onedrive'); ?>
              <?php elseif (!empty($cred_errors) && in_array('client_secret_missing', $cred_errors, true)) : ?>
                <?php echo esc_html__('Client secret value is missing. Paste the client secret value and click Save.', 'seljedrive-document-library-for-onedrive'); ?>
              <?php elseif (!empty($cred_errors) && in_array('client_secret_looks_like_id', $cred_errors, true)) : ?>
                <?php echo esc_html__('Client secret value looks like a Secret ID. Use the client secret value instead.', 'seljedrive-document-library-for-onedrive'); ?>
              <?php else : ?>
                <?php echo esc_html__('Enter a valid Client ID and client secret value, click Save, then connect.', 'seljedrive-document-library-for-onedrive'); ?>
              <?php endif; ?>
            </p>
          <?php endif; ?>
        <?php endif; ?>
      </div>

      <div class="svf-settings-card">
        <h2 style="margin-top:0"><?php echo esc_html__('Libraries', 'seljedrive-document-library-for-onedrive'); ?></h2>

        <?php if (empty($libraries_for_table)) : ?>
          <p><?php echo esc_html__('No libraries yet.', 'seljedrive-document-library-for-onedrive'); ?></p>
        <?php else : ?>
          <table class="widefat striped">
            <thead>
              <tr>
                <th><?php echo esc_html__('Name', 'seljedrive-document-library-for-onedrive'); ?></th>
                <th><?php echo esc_html__('Access', 'seljedrive-document-library-for-onedrive'); ?></th>
                <th><?php echo esc_html__('Shortcode', 'seljedrive-document-library-for-onedrive'); ?></th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($libraries_for_table as $sodl_id => $sodl_lib) :
                  if (!is_array($sodl_lib)) {
                      continue;
                  }
                  $sodl_name = (string)($sodl_lib['name'] ?? '');
                  $sodl_mode = (string)($sodl_lib['access_mode'] ?? 'public');
                  $sodl_shortcode = '[so_doc_library id="' . esc_attr((string)$sodl_id) . '"]';
                  $sodl_edit_link = add_query_arg([
                      'edit_library' => (string)$sodl_id,
                      '_wpnonce' => wp_create_nonce('sodl_edit_library'),
                  ], $redirect_uri);
              ?>
                <tr>
                  <td><?php echo esc_html($sodl_name); ?></td>
                  <td><?php echo esc_html($sodl_mode); ?></td>
                  <td>
                    <button type="button" class="button-link sodl-copy-shortcode"
                            data-shortcode="<?php echo esc_attr($sodl_shortcode); ?>"
                            title="<?php echo esc_attr($copy_shortcode_title); ?>">
                      <code><?php echo esc_html($sodl_shortcode); ?></code>
                    </button>
                  </td>
                  <td>
                    <div class="sodl-library-actions">
                      <button type="button" class="button sodl-copy-shortcode"
                              data-shortcode="<?php echo esc_attr($sodl_shortcode); ?>"
                              title="<?php echo esc_attr($copy_shortcode_title); ?>">
                        <?php echo esc_html($copy_label); ?>
                      </button>
                      <a class="button" href="<?php echo esc_url($sodl_edit_link); ?>">
                        <?php echo esc_html__('Edit', 'seljedrive-document-library-for-onedrive'); ?>
                      </a>
                      <form method="post">
                        <?php wp_nonce_field('sodl_settings'); ?>
                        <input type="hidden" name="sodl_action" value="delete_library" />
                        <input type="hidden" name="library_id" value="<?php echo esc_attr((string)$sodl_id); ?>" />
                        <button type="submit" class="button button-link-delete"
                                onclick="return confirm('<?php echo esc_js($confirm_delete); ?>');">
                          <?php echo esc_html__('Delete', 'seljedrive-document-library-for-onedrive'); ?>
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>

        <h3 style="margin-top:20px">
          <?php echo esc_html($edit_lib ? __('Edit Library', 'seljedrive-document-library-for-onedrive') : __('Add Library', 'seljedrive-document-library-for-onedrive')); ?>
        </h3>

        <form method="post">
          <?php wp_nonce_field('sodl_settings'); ?>
          <input type="hidden" name="library_id" value="<?php echo esc_attr($lib_id); ?>" />

          <table class="form-table" role="presentation">
            <tr>
              <th scope="row">
                <label for="sodl_library_name">
                  <?php echo esc_html__('Name', 'seljedrive-document-library-for-onedrive'); ?>
                  <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('A label to identify this library in the admin. Not shown to visitors on the front end.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
                </label>
              </th>
              <td>
                <input id="sodl_library_name" name="library_name" type="text" class="regular-text"
                       value="<?php echo esc_attr($lib_name); ?>" />
              </td>
            </tr>
            <tr>
              <th scope="row">
                <label for="sodl_share_url">
                  <?php echo esc_html__('Folder Share URL', 'seljedrive-document-library-for-onedrive'); ?>
                  <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('The sharing link for your OneDrive folder, typically starting with https://1drv.ms/... Create it in OneDrive by right-clicking a folder → Share → Copy link.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
                </label>
              </th>
              <td>
                <input id="sodl_share_url" name="share_url" type="url" class="large-text"
                       value="<?php echo esc_attr($lib_share); ?>" />
                <p class="description"><?php echo esc_html__('Typically a https://1drv.ms/... link from OneDrive → right-click folder → Share → Copy link.', 'seljedrive-document-library-for-onedrive'); ?></p>
              </td>
            </tr>
            <tr>
              <th scope="row">
                <label for="sodl_access_mode">
                  <?php echo esc_html__('Access', 'seljedrive-document-library-for-onedrive'); ?>
                  <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('Controls who can view this document library on the front end. Public = anyone, Logged-in users = only WordPress users who are signed in, Specific roles = only users with the selected roles.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
                </label>
              </th>
              <td>
                <select id="sodl_access_mode" name="access_mode">
                  <option value="public"<?php selected($lib_mode, 'public'); ?>><?php echo esc_html__('Public', 'seljedrive-document-library-for-onedrive'); ?></option>
                  <option value="logged_in"<?php selected($lib_mode, 'logged_in'); ?>><?php echo esc_html__('Logged-in users', 'seljedrive-document-library-for-onedrive'); ?></option>
                  <option value="roles"<?php selected($lib_mode, 'roles'); ?>><?php echo esc_html__('Specific roles', 'seljedrive-document-library-for-onedrive'); ?></option>
                </select>
              </td>
            </tr>
            <tr class="sodl-roles-row">
              <th scope="row">
                <?php echo esc_html__('Allowed roles', 'seljedrive-document-library-for-onedrive'); ?>
                <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('Select which user roles can view this library. Only applies when Access is set to Specific roles.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
              </th>
              <td>
                <?php foreach ($roles as $sodl_role_key => $sodl_role) : ?>
                  <label style="display:block">
                    <input type="checkbox" name="allowed_roles[]" value="<?php echo esc_attr((string)$sodl_role_key); ?>" <?php checked(in_array((string)$sodl_role_key, $lib_roles, true), true); ?> />
                    <?php echo esc_html((string)$sodl_role['name']); ?>
                  </label>
                <?php endforeach; ?>
              </td>
            </tr>
            <tr>
              <th scope="row">
                <?php echo esc_html__('Customization', 'seljedrive-document-library-for-onedrive'); ?>
              </th>
              <td>
                <label style="display:block">
                  <input type="checkbox" name="hide_open" value="1"<?php checked($lib_hide_open, true); ?> />
                  <?php echo esc_html__('Hide Open button', 'seljedrive-document-library-for-onedrive'); ?>
                  <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('Hides the Open button that opens the file in OneDrive. Files can still be downloaded unless Download is also hidden.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
                </label>
                <label style="display:block">
                  <input type="checkbox" name="hide_download" value="1"<?php checked($lib_hide_download, true); ?> />
                  <?php echo esc_html__('Hide Download button', 'seljedrive-document-library-for-onedrive'); ?>
                  <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('Hides the Download button. Files can still be opened in OneDrive unless Open is also hidden.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
                </label>
                <label style="display:block">
                  <input type="checkbox" name="remove_header" value="1"<?php checked($lib_remove_header, true); ?> />
                  <?php echo esc_html__('Remove header from frontend', 'seljedrive-document-library-for-onedrive'); ?>
                  <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('Removes the library title and breadcrumb navigation bar shown above the file list on the front end.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
                </label>
                <label style="display:block">
                  <input type="checkbox" name="use_thumbnails" value="1"<?php checked($lib_use_thumbnails, true); ?> />
                  <?php echo esc_html__('Icon is preview of file content', 'seljedrive-document-library-for-onedrive'); ?>
                  <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('Shows a thumbnail image preview for image files instead of a generic file icon. May slightly slow down loading for large folders.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
                </label>
                <label style="display:block">
                  <?php echo esc_html__('Frontend language', 'seljedrive-document-library-for-onedrive'); ?>
                  <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('The language used for UI elements (buttons, labels, breadcrumbs) in the embedded library. Defaults to the WordPress site language.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
                  <select name="frontend_locale">
                    <option value=""<?php selected($lib_frontend_locale, ''); ?>><?php echo esc_html__('Default (site language)', 'seljedrive-document-library-for-onedrive'); ?></option>
                    <?php foreach ($available_locales as $sodl_loc) :
                        if ($sodl_loc === '') {
                            continue;
                        }
                    ?>
                      <option value="<?php echo esc_attr((string)$sodl_loc); ?>"<?php selected($lib_frontend_locale, (string)$sodl_loc); ?>><?php echo esc_html((string)$sodl_loc); ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label style="display:block">
                  <?php echo esc_html__('Root folder label', 'seljedrive-document-library-for-onedrive'); ?>
                  <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('Custom label for the top-level folder shown in the breadcrumb navigation. Leave blank to use the folder name from OneDrive.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
                  <input name="root_label" type="text" class="regular-text" value="<?php echo esc_attr($lib_root_label); ?>" />
                </label>
              </td>
            </tr>
            <tr>
              <th scope="row">
                <label for="sodl_allowed_exts">
                  <?php echo esc_html__('Allowed file extensions', 'seljedrive-document-library-for-onedrive'); ?>
                  <span class="sodl-help-tip" tabindex="0" data-tooltip="<?php echo esc_attr__('Comma-separated list of file extensions to show (e.g. pdf,docx,xlsx). Leave blank to show all file types. No dots needed.', 'seljedrive-document-library-for-onedrive'); ?>">i</span>
                </label>
              </th>
              <td>
                <input id="sodl_allowed_exts" name="allowed_exts" type="text" class="regular-text"
                       value="<?php echo esc_attr($lib_allowed_exts); ?>" placeholder="pdf,docx,xlsx" />
                <p class="description"><?php echo esc_html__('Leave blank to show all file types.', 'seljedrive-document-library-for-onedrive'); ?></p>
              </td>
            </tr>
          </table>

          <p class="submit">
            <button type="submit" class="button button-primary" name="sodl_action" value="save_library">
              <?php echo esc_html($edit_lib ? __('Update Library', 'seljedrive-document-library-for-onedrive') : __('Add Library', 'seljedrive-document-library-for-onedrive')); ?>
            </button>
            <?php if ($edit_lib) : ?>
              <a class="button" href="<?php echo esc_url($redirect_uri); ?>"><?php echo esc_html__('Cancel', 'seljedrive-document-library-for-onedrive'); ?></a>
              <button type="submit" class="button button-link-delete" name="sodl_action" value="delete_library" onclick="return confirm('<?php echo esc_js($confirm_delete); ?>');">
                <?php echo esc_html__('Delete', 'seljedrive-document-library-for-onedrive'); ?>
              </button>
            <?php endif; ?>
          </p>
        </form>

      </div>

    </div>

    <div class="svf-settings-sidebar">
      <div class="svf-sidebar-box">
        <h3><?php echo esc_html__('-FROM THE DEVELOPER-', 'seljedrive-document-library-for-onedrive'); ?></h3>
        <ul class="svf-doc-links">
          <li>
            <a href="https://seljenes.no/" target="_blank" rel="noopener noreferrer">
              <?php echo esc_html__('Developer webpage', 'seljedrive-document-library-for-onedrive'); ?>
            </a>
          </li>
          <li>
            <button id="sodl-docs-open" class="button-link sodl-doc-link-btn">
              <?php echo esc_html__('Documentation', 'seljedrive-document-library-for-onedrive'); ?>
            </button>
          </li>
        </ul>

        <h4 class="svf-sidebar-heading"><?php echo esc_html__('Other plugins', 'seljedrive-document-library-for-onedrive'); ?></h4>
        <ul class="svf-doc-links">
          <li>
            <a href="https://wordpress.org/plugins/seljedrive-document-library-for-google-drive/" target="_blank" rel="noopener noreferrer">
              <?php echo esc_html__('seljeDrive Document Library for Google Drive', 'seljedrive-document-library-for-onedrive'); ?>
            </a>
          </li>
          <li>
            <a href="https://wordpress.org/plugins/seljevisitorsflags/" target="_blank" rel="noopener noreferrer">
              <?php echo esc_html__('selje Visitors Flags', 'seljedrive-document-library-for-onedrive'); ?>
            </a>
          </li>
        </ul>

        <h4 class="svf-sidebar-heading"><?php echo esc_html__('Other software', 'seljedrive-document-library-for-onedrive'); ?></h4>
        <ul class="svf-doc-links">
          <li>
            <a href="https://play.google.com/store/apps/details?id=no.league4friends.app" target="_blank" rel="noopener noreferrer">
              <?php echo esc_html__('Leagues 4 Friends - Run any league or tournament with your friends or foes', 'seljedrive-document-library-for-onedrive'); ?>
            </a>
          </li>
          <li>
            <a href="https://stimeflow.org" target="_blank" rel="noopener noreferrer">
              <?php echo esc_html__('sTimeFlow - timeline builder', 'seljedrive-document-library-for-onedrive'); ?>
            </a>
          </li>
          <li>
            <a href="https://skrivline.com" target="_blank" rel="noopener noreferrer">
              <?php echo esc_html__('skrivline - your notetaking app', 'seljedrive-document-library-for-onedrive'); ?>
            </a>
          </li>
        </ul>

        <h4 class="svf-sidebar-heading"><?php echo esc_html__('Contact', 'seljedrive-document-library-for-onedrive'); ?></h4>
        <ul class="svf-doc-links">
          <li>
            <a href="https://discord.gg/CAdgskTt6Q" target="_blank" rel="noopener noreferrer">
              <?php echo esc_html__('Discord', 'seljedrive-document-library-for-onedrive'); ?>
            </a>
          </li>
          <li>
            <a href="https://seljenes.no" target="_blank" rel="noopener noreferrer">
              <?php echo esc_html__('seljeSoft', 'seljedrive-document-library-for-onedrive'); ?>
            </a>
          </li>
        </ul>

        <h4 class="svf-sidebar-heading"><?php echo esc_html__('Visit our vacation homes', 'seljedrive-document-library-for-onedrive'); ?></h4>
        <ul class="svf-doc-links">
          <li>
            <a href="https://en.sansel.no" target="_blank" rel="noopener noreferrer">
              <?php echo esc_html__('Sansel Rental - your vacation homes in Norway and Spain', 'seljedrive-document-library-for-onedrive'); ?>
            </a>
          </li>
        </ul>
      </div>
    </div>

  </div>

</div>

<div id="sodl-readme-overlay" role="dialog" aria-modal="true" aria-labelledby="sodl-readme-title">
  <div id="sodl-readme-backdrop"></div>
  <div id="sodl-readme-modal">
    <div id="sodl-readme-modal-header">
      <span id="sodl-readme-title"><?php echo esc_html__('Documentation', 'seljedrive-document-library-for-onedrive'); ?></span>
      <button id="sodl-readme-close" aria-label="<?php echo esc_attr__('Close', 'seljedrive-document-library-for-onedrive'); ?>">&#x2715;</button>
    </div>
    <div id="sodl-readme-modal-body">
      <?php echo wp_kses($readme_html, $sodl_readme_kses); ?>
    </div>
  </div>
</div>

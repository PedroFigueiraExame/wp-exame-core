<?php
if ( ! defined('ABSPATH') ) exit;

add_action('admin_menu', function () {
  // Defina quais CPTs terão a página (pode vir do teu registry/config)
  $post_types = [
    'exame_portfolio',
    // 'exame_services',
    // ...
  ];

  foreach ($post_types as $pt) {
    add_submenu_page(
      'edit.php?post_type=' . $pt,
      __('Webhooks', 'httfox'),
      __('Webhooks', 'httfox'),
      'manage_options',
      'httfox-webhooks-' . $pt,
      function () use ($pt) {
        exame_render_webhooks_page($pt);
      }
    );
  }
});


function exame_render_webhooks_page(string $post_type): void {
  if ( ! current_user_can('manage_options') ) return;

  $all = exame_get_webhooks_option();
  $endpoints = $all[$post_type]['endpoints'] ?? [];
  if ( ! is_array($endpoints) ) $endpoints = [];

  ?>
  <div class="wrap">
    <h1><?php echo esc_html(sprintf(__('Webhooks — %s', 'httfox'), $post_type)); ?></h1>

    <h2><?php esc_html_e('Adicionar endpoint', 'httfox'); ?></h2>

    <form 
      id="httfox-add-endpoint-form"  
      method="post" 
      action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
    >
      <?php wp_nonce_field('exame_save_webhook'); ?>
      <input type="hidden" name="action" value="exame_save_webhook">
      <input type="hidden" name="post_type" value="<?php echo esc_attr($post_type); ?>">

      <table class="form-table" role="presentation">
        <tr>
          <th scope="row"><label for="label"><?php esc_html_e('Label', 'httfox'); ?></label></th>
          <td><input name="label" id="label" type="text" class="regular-text" placeholder="prod / staging / local"></td>
        </tr>

        <tr>
          <th scope="row"><label for="url"><?php esc_html_e('Webhook URL', 'httfox'); ?></label></th>
          <td><input name="url" id="url" type="url" class="regular-text" required placeholder="https://.../api/webhooks/wp"></td>
        </tr>

        <tr>
          <th scope="row"><?php esc_html_e('Token', 'httfox'); ?></th>
          <td><p class="description"><?php esc_html_e('Um token será gerado automaticamente para este endpoint.', 'httfox'); ?></p></td>
        </tr>
      </table>

      <?php submit_button(__('Salvar endpoint', 'httfox')); ?>
    </form>

    <hr />

    <h2><?php esc_html_e('Endpoints cadastrados', 'httfox'); ?></h2>

    <?php if ( empty($endpoints) ) : ?>
      <p><?php esc_html_e('Nenhum endpoint cadastrado ainda.', 'httfox'); ?></p>
    <?php else : ?>
      <table class="widefat striped">
        <thead>
          <tr>
            <th><?php esc_html_e('Label', 'httfox'); ?></th>
            <th><?php esc_html_e('URL', 'httfox'); ?></th>
            <th><?php esc_html_e('Token', 'httfox'); ?></th>
            <th><?php esc_html_e('Ações', 'httfox'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($endpoints as $ep) : ?>
            <tr>
              <td><?php echo esc_html($ep['label'] ?? ''); ?></td>
              <td><code><?php echo esc_html($ep['url'] ?? ''); ?></code></td>
              <td><code><?php echo esc_html(exame_mask_token($ep['token'] ?? '')); ?></code></td>
              <td>
                <form 
                  style="display:inline" 
                  method="post" 
                  action="<?php echo esc_url(admin_url('admin-post.php')); ?>" 
                  data-httfox-confirm="<?php echo esc_attr__('Gerar um novo token vai invalidar o token atual. Quer continuar?', 'httfox'); ?>"
                  data-httfox-confirm-title="<?php echo esc_attr__('Confirmar atualização de token', 'httfox'); ?>"
                  data-httfox-confirm-variant="danger"
                >
                  <?php wp_nonce_field('exame_regen_token'); ?>
                  <input type="hidden" name="action" value="exame_regen_token">
                  <input type="hidden" name="post_type" value="<?php echo esc_attr($post_type); ?>">
                  <input type="hidden" name="endpoint_id" value="<?php echo esc_attr($ep['id'] ?? ''); ?>">
                  <?php submit_button(__('Gerar novo token', 'httfox'), 'secondary', 'exame_regen_submit', false); ?>
                </form>
                
                <form 
                  style="display:inline" 
                  method="post" 
                  action="<?php echo esc_url(admin_url('admin-post.php')); ?>" 
                  data-httfox-confirm="<?php echo esc_attr__('Tem certeza que deseja remover este endpoint? Essa ação não pode ser desfeita.', 'httfox'); ?>"
                  data-httfox-confirm-title="<?php echo esc_attr__('Confirmar remoção', 'httfox'); ?>"
                  data-httfox-confirm-variant="danger"
                >
                  <?php wp_nonce_field('exame_delete_endpoint'); ?>
                  <input type="hidden" name="action" value="exame_delete_endpoint">
                  <input type="hidden" name="post_type" value="<?php echo esc_attr($post_type); ?>">
                  <input type="hidden" name="endpoint_id" value="<?php echo esc_attr($ep['id'] ?? ''); ?>">
                  <?php submit_button(__('Remover', 'httfox'), 'delete', 'exame_delete_submit', false); ?>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
  <?php
}

function exame_mask_token(string $token): string {
  $len = strlen($token);
  if ($len <= 8) return str_repeat('•', $len);
  return substr($token, 0, 4) . str_repeat('•', max(0, $len - 8)) . substr($token, -4);
}


add_action('admin_enqueue_scripts', function ($hook) {
  // Só carrega na tua página do plugin
  $page = isset($_GET['page']) ? sanitize_key($_GET['page']) : '';
  if ( strpos($page, 'httfox-webhooks-') !== 0 ) {
    return;
  }

  // Dependências do modal do WP
  wp_enqueue_script('jquery-ui-dialog');
  wp_enqueue_style('wp-jquery-ui-dialog');

  // CSS do botão vermelho / ajustes do modal
  wp_enqueue_style(
    'httfox-webhooks-dialog',
    plugins_url('assets/admin/webhooks-dialog.css', EXAME_CORE_MAIN_FILE),
    [],
    EXAME_CORE_VERSION
  );

  // JS do modal (confirm + token modal, etc.)
  wp_enqueue_script(
    'httfox-webhooks-dialog',
    plugins_url('assets/admin/webhooks-dialog.js', EXAME_CORE_MAIN_FILE),
    ['jquery', 'jquery-ui-dialog'],
    EXAME_CORE_VERSION,
    true
  );
});




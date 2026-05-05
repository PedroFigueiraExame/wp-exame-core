<?php
if ( ! defined('ABSPATH') ) exit;

add_action('admin_menu', function () {
    add_menu_page(
        __('Termos de Busca', 'exame-core'),
        __('Termos de Busca', 'exame-core'),
        'manage_options',
        'exame-terms',
        'exame_render_terms_page',
        'dashicons-tag',
        30
    );
});

function exame_render_terms_page(): void {
    if ( ! current_user_can('manage_options') ) return;

    $terms = exame_get_terms_option();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Termos de Busca', 'exame-core'); ?></h1>

        <h2><?php esc_html_e('Adicionar termo', 'exame-core'); ?></h2>

        <form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>">
            <?php wp_nonce_field('exame_add_term'); ?>
            <input type="hidden" name="action" value="exame_add_term">

            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row">
                        <label for="exame-term-value"><?php esc_html_e('Frase', 'exame-core'); ?></label>
                    </th>
                    <td>
                        <input
                            name="value"
                            id="exame-term-value"
                            type="text"
                            class="regular-text"
                            required
                            placeholder="Ex: Queda da bolsa de valores"
                        >
                    </td>
                </tr>
            </table>

            <?php submit_button( __('Adicionar', 'exame-core') ); ?>
        </form>

        <hr>

        <h2><?php esc_html_e('Termos cadastrados', 'exame-core'); ?></h2>

        <?php if ( empty($terms) ) : ?>
            <p><?php esc_html_e('Nenhum termo cadastrado ainda.', 'exame-core'); ?></p>
        <?php else : ?>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Frase', 'exame-core'); ?></th>
                        <th><?php esc_html_e('Criado em', 'exame-core'); ?></th>
                        <th><?php esc_html_e('Ações', 'exame-core'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $terms as $term ) :
                        $id = esc_attr($term['id'] ?? '');
                    ?>
                        <tr id="exame-term-row-<?php echo $id; ?>">
                            <td>
                                <strong class="exame-term-display-<?php echo $id; ?>">
                                    <?php echo esc_html($term['value'] ?? ''); ?>
                                </strong>
                            </td>
                            <td>
                                <?php echo esc_html(
                                    isset($term['created_at'])
                                        ? date_i18n('d/m/Y H:i', $term['created_at'])
                                        : '—'
                                ); ?>
                            </td>
                            <td>
                                <button
                                    type="button"
                                    class="button"
                                    onclick="exameTermToggleEdit('<?php echo $id; ?>')"
                                >
                                    <?php esc_html_e('Editar', 'exame-core'); ?>
                                </button>

                                <form style="display:inline" method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>">
                                    <?php wp_nonce_field('exame_delete_term'); ?>
                                    <input type="hidden" name="action" value="exame_delete_term">
                                    <input type="hidden" name="term_id" value="<?php echo $id; ?>">
                                    <input
                                        type="submit"
                                        class="button button-link-delete"
                                        value="<?php esc_attr_e('Remover', 'exame-core'); ?>"
                                        onclick="return confirm('<?php esc_attr_e('Remover este termo?', 'exame-core'); ?>')"
                                    >
                                </form>
                            </td>
                        </tr>

                        <tr id="exame-term-edit-<?php echo $id; ?>" style="display:none">
                            <td colspan="3">
                                <input
                                    type="text"
                                    id="exame-term-input-<?php echo $id; ?>"
                                    class="regular-text"
                                    value="<?php echo esc_attr($term['value'] ?? ''); ?>"
                                >
                                <button
                                    type="button"
                                    class="button button-primary"
                                    onclick="exameTermSave('<?php echo $id; ?>')"
                                >
                                    <?php esc_html_e('Salvar', 'exame-core'); ?>
                                </button>
                                <button
                                    type="button"
                                    class="button"
                                    onclick="exameTermToggleEdit('<?php echo $id; ?>')"
                                >
                                    <?php esc_html_e('Cancelar', 'exame-core'); ?>
                                </button>
                                <span id="exame-term-msg-<?php echo $id; ?>" style="margin-left:8px"></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <script>
    function exameTermToggleEdit(id) {
        var row = document.getElementById('exame-term-edit-' + id);
        row.style.display = row.style.display === 'none' ? '' : 'none';
    }

    function exameTermSave(id) {
        var input = document.getElementById('exame-term-input-' + id);
        var msg   = document.getElementById('exame-term-msg-' + id);
        var value = input.value.trim();

        if (!value) return;

        msg.textContent = '<?php esc_html_e('Salvando…', 'exame-core'); ?>';

        var data = new FormData();
        data.append('action', 'exame_update_term');
        data.append('term_id', id);
        data.append('value', value);
        data.append('nonce', '<?php echo esc_js( wp_create_nonce('exame_update_term') ); ?>');

        fetch('<?php echo esc_js( admin_url('admin-ajax.php') ); ?>', { method: 'POST', body: data })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.success) {
                    document.querySelector('.exame-term-display-' + id).textContent = value;
                    exameTermToggleEdit(id);
                    msg.textContent = '';
                } else {
                    msg.textContent = res.data && res.data.message
                        ? res.data.message
                        : '<?php esc_html_e('Erro ao salvar.', 'exame-core'); ?>';
                }
            })
            .catch(function () {
                msg.textContent = '<?php esc_html_e('Erro ao salvar.', 'exame-core'); ?>';
            });
    }
    </script>
    <?php
}
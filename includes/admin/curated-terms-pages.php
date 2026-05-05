<?php
if ( ! defined('ABSPATH') ) exit;

add_action('admin_menu', function () {
    add_submenu_page(
        'exame-terms',
        __('Termos Curados', 'exame-core'),
        __('Termos Curados', 'exame-core'),
        'manage_options',
        'exame-curated-terms',
        'exame_render_curated_terms_page'
    );
});

add_action('admin_post_exame_run_curation', function () {
    if ( ! current_user_can('manage_options') ) wp_die('Sem permissão.');
    check_admin_referer('exame_run_curation');

    exame_run_terms_curation();

    wp_redirect( add_query_arg(
        [ 'page' => 'exame-curated-terms', 'exame_curated' => '1' ],
        admin_url('admin.php')
    ) );
    exit;
});

function exame_render_curated_terms_page(): void {
    if ( ! current_user_can('manage_options') ) return;

    $curated   = exame_get_curated_terms();
    $raw_terms = exame_get_terms_option();

    $raw_by_id = [];
    foreach ( $raw_terms as $t ) {
        $raw_by_id[ $t['id'] ] = $t['value'];
    }

    $api_key_ok    = defined('EXAME_GEMINI_API_KEY') && EXAME_GEMINI_API_KEY !== '';
    $next_cron     = wp_next_scheduled('exame_curate_terms');
    $curation_done = isset($_GET['exame_curated']);
    $last_error    = exame_gemini_get_last_error();
    ?>
    <div class="wrap">
        <h1><?php esc_html_e('Termos Curados', 'exame-core'); ?></h1>

        <?php if ( $curation_done ) : ?>
            <?php if ( $last_error === null ) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Curadoria executada com sucesso.', 'exame-core'); ?></p>
                </div>
            <?php else : ?>
                <div class="notice notice-error is-dismissible">
                    <p><strong><?php esc_html_e('Erro na curadoria:', 'exame-core'); ?></strong>
                    <?php echo esc_html($last_error); ?></p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <div style="background:#fff;border:1px solid #ccd0d4;padding:16px 20px;margin:16px 0;border-radius:3px">
            <h3 style="margin-top:0"><?php esc_html_e('Status', 'exame-core'); ?></h3>
            <table style="border-collapse:collapse;width:100%;max-width:500px">
                <tr>
                    <td style="padding:4px 0;width:200px;color:#666"><?php esc_html_e('Chave Gemini configurada', 'exame-core'); ?></td>
                    <td><?php echo $api_key_ok
                        ? '<span style="color:green">&#10003; Sim</span>'
                        : '<span style="color:red">&#10007; Não — defina EXAME_GEMINI_API_KEY no wp-config.php</span>';
                    ?></td>
                </tr>
                <tr>
                    <td style="padding:4px 0;color:#666"><?php esc_html_e('Termos brutos', 'exame-core'); ?></td>
                    <td><?php echo count($raw_terms); ?></td>
                </tr>
                <tr>
                    <td style="padding:4px 0;color:#666"><?php esc_html_e('Termos curados', 'exame-core'); ?></td>
                    <td><?php echo count($curated); ?></td>
                </tr>
                <tr>
                    <td style="padding:4px 0;color:#666"><?php esc_html_e('Próximo cron agendado', 'exame-core'); ?></td>
                    <td><?php echo $next_cron
                        ? esc_html( date_i18n('d/m/Y H:i:s', $next_cron) )
                        : '<span style="color:#666">—</span>';
                    ?></td>
                </tr>
                <tr>
                    <td style="padding:4px 0;color:#666;vertical-align:top"><?php esc_html_e('Último erro Gemini', 'exame-core'); ?></td>
                    <td><?php if ( $last_error !== null ) : ?>
                        <span style="color:red"><?php echo esc_html($last_error); ?></span>
                    <?php else : ?>
                        <span style="color:green">—</span>
                    <?php endif; ?></td>
                </tr>
            </table>
        </div>

        <form method="post" action="<?php echo esc_url( admin_url('admin-post.php') ); ?>">
            <?php wp_nonce_field('exame_run_curation'); ?>
            <input type="hidden" name="action" value="exame_run_curation">
            <?php submit_button(
                __('Executar curadoria agora', 'exame-core'),
                'secondary',
                'submit',
                false
            ); ?>
            <span style="margin-left:8px;color:#666;font-size:12px">
                <?php esc_html_e('Executa de forma síncrona, sem depender do WP Cron.', 'exame-core'); ?>
            </span>
        </form>

        <hr>

        <?php if ( empty($curated) ) : ?>
            <p><?php esc_html_e('Nenhum termo curado ainda. Clique em "Executar curadoria agora" ou envie uma pesquisa para disparar a análise.', 'exame-core'); ?></p>
        <?php else : ?>
            <h2><?php printf(
                esc_html__('%d termo(s) curado(s)', 'exame-core'),
                count($curated)
            ); ?></h2>

            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Termo curado', 'exame-core'); ?></th>
                        <th style="text-align:center"><?php esc_html_e('Buscas', 'exame-core'); ?></th>
                        <th style="text-align:center"><?php esc_html_e('Relevância', 'exame-core'); ?></th>
                        <th><?php esc_html_e('Termos originais', 'exame-core'); ?></th>
                        <th><?php esc_html_e('Atualizado em', 'exame-core'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $curated as $item ) : ?>
                        <tr>
                            <td><strong><?php echo esc_html($item['value'] ?? ''); ?></strong></td>
                            <td style="text-align:center"><?php echo (int) ($item['count'] ?? count($item['source_ids'] ?? [])); ?></td>
                            <td style="text-align:center"><?php
                                if ( ! isset($item['relevance_score']) ) {
                                    echo '<span style="color:#999">—</span>';
                                } else {
                                    $score = (int) $item['relevance_score'];
                                    $color = $score >= 7 ? 'green' : ($score >= 4 ? '#b87400' : '#999');
                                    echo '<span style="color:' . $color . ';font-weight:bold">' . $score . '/10</span>';
                                }
                            ?></td>
                            <td style="color:#666;font-size:12px">
                                <?php echo esc_html( implode(', ', array_map(
                                    fn($sid) => $raw_by_id[$sid] ?? $sid,
                                    $item['source_ids'] ?? []
                                )) ); ?>
                            </td>
                            <td>
                                <?php echo esc_html(
                                    isset($item['updated_at'])
                                        ? date_i18n('d/m/Y H:i', $item['updated_at'])
                                        : '—'
                                ); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
}
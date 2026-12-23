<?php

/**
 * Entrega os arquivos de /uploads a quem está logado e tem acesso ao núcleo,
 * projeto ou pessoa a que o arquivo pertence. O .htaccess manda toda URL
 * /uploads/... para cá; o Apache nunca serve a pasta diretamente.
 */
class ArquivoController
{
    private const TIPOS = [
        'webp' => 'image/webp', 'jpg' => 'image/jpeg', 'png' => 'image/png',
        'gif'  => 'image/gif',  'pdf' => 'application/pdf',
    ];

    public function show(string $path): void
    {
        Auth::requireAuth();

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!isset(self::TIPOS[$ext]) || !preg_match('#^[a-z0-9_]+(/[a-z0-9_]+)*\.[a-z]+$#', $path)) {
            $this->negar(404);
        }
        // Mesma resposta para "não existe" e "não é seu": não revela nada.
        if (!is_file(UPLOAD_PATH . '/' . $path) || !$this->autorizado($path, (int) Auth::id())) {
            $this->negar(404);
        }
        session_write_close(); // não trava as outras imagens da mesma página

        $arquivo = UPLOAD_PATH . '/' . $path;
        $etag    = '"' . md5($path . filemtime($arquivo)) . '"';
        header_remove('Pragma');
        header('Expires: 0'); // presente, impede o mod_expires de marcar 1 ano
        // no-cache = pode guardar, mas confere o acesso aqui a cada uso.
        header('Cache-Control: private, no-cache');
        header('ETag: ' . $etag);
        header('X-Content-Type-Options: nosniff');
        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            return;
        }
        header('Content-Type: ' . self::TIPOS[$ext]);
        header('Content-Length: ' . filesize($arquivo));
        header('Content-Disposition: inline; filename="' . basename($path) . '"');
        while (ob_get_level()) ob_end_clean();
        readfile($arquivo);
    }

    private function autorizado(string $path, int $uid): bool
    {
        if (Escopo::isSuperAdmin($uid)) return true;

        $pasta = explode('/', preg_replace('#^originais/#', '', $path))[0];
        switch ($pasta) {
            case 'logos':
            case 'institutos':
                return true;

            case 'fotos':
                foreach ($this->buscar("SELECT nucleo_id, usuario_id FROM alunos WHERE foto = ?", [$path]) as $a) {
                    if ((int) $a['usuario_id'] === $uid || Escopo::podeAcessarNucleo($uid, (int) $a['nucleo_id'])) return true;
                }
                foreach ($this->buscar("SELECT id FROM usuarios WHERE foto = ?", [$path]) as $u) {
                    if ((int) $u['id'] === $uid) return true;
                    if (Auth::perfil() === 'gestor' && Escopo::podeVerPessoa($uid, (int) $u['id'])) return true;
                }
                return false;

            case 'evidencias':
                // Quem lê relatórios precisa ver as fotos que estão neles.
                if (!Operacional::pode() && !array_filter(
                    ['evidencias.visualizar', 'relatorios.preencher', 'relatorios.aprovar', 'relatorios.visualizar', 'prestacao_contas.visualizar', 'historico.lancar'],
                    fn($p) => Permissao::has($uid, $p)
                )) return false;
                return $this->algumNucleo($uid, "
                    SELECT a.nucleo_id FROM atividade_evidencias e JOIN atividades a ON a.id = e.atividade_id
                    WHERE e.arquivo_path = ? OR e.arquivo_original = ?", [$path, $path]);

            case 'relatorios':
                require_once ROOT_PATH . '/app/helpers/Relatorio.php';
                foreach ($this->buscar("
                    SELECT r.projeto_id, r.nucleo_id FROM relatorio_fotos f JOIN relatorios r ON r.id = f.relatorio_id
                    WHERE f.arquivo_path = ? OR f.arquivo_original = ?", [$path, $path]) as $r) {
                    if (Relatorio::podeVer($r)) return true;
                }
                return false;

            case 'relatorios_anteriores':
                require_once ROOT_PATH . '/app/helpers/Relatorio.php';
                foreach ($this->buscar("SELECT projeto_id, nucleo_id FROM relatorios_anteriores WHERE arquivo_path = ?", [$path]) as $r) {
                    if (Relatorio::podeVer($r)) return true;
                }
                return false;

            case 'equipe_documentos':
                foreach ($this->buscar("SELECT usuario_id FROM equipe_documentos WHERE arquivo_path = ?", [$path]) as $d) {
                    if ((int) $d['usuario_id'] === $uid) return true;
                    if (Permissao::has($uid, 'documentos.visualizar') && Escopo::podeVerPessoa($uid, (int) $d['usuario_id'])) return true;
                }
                return false;

            case 'despesas':
                if (!Permissao::has($uid, 'despesas.visualizar')) return false;
                foreach ($this->buscar("
                    SELECT t.projeto_id FROM despesas d JOIN termos_fomento t ON t.id = d.termo_fomento_id
                    WHERE d.documento_path = ? OR d.comprovante_path = ?", [$path, $path]) as $d) {
                    if (in_array((int) $d['projeto_id'], Escopo::projetosInteiros($uid), true)) return true;
                }
                return false;

            case 'depoimentos':
                return Permissao::has($uid, 'depoimentos.visualizar')
                    && $this->algumNucleo($uid, "SELECT nucleo_id FROM depoimentos WHERE arquivo_path = ? OR arquivo_original = ?", [$path, $path]);

            case 'termos_fomento':
                if (!Permissao::has($uid, 'termos_fomento.visualizar') && !Permissao::has($uid, 'prestacao_contas.visualizar')) return false;
                foreach ($this->buscar("
                    SELECT t.projeto_id FROM termo_fomento_anexos x JOIN termos_fomento t ON t.id = x.termo_fomento_id
                    WHERE x.arquivo_path = ?", [$path]) as $t) {
                    if (Escopo::podeAcessarProjeto($uid, (int) $t['projeto_id'])) return true;
                }
                return false;
        }
        return false;
    }

    private function algumNucleo(int $uid, string $sql, array $params): bool
    {
        foreach ($this->buscar($sql, $params) as $linha) {
            if (Escopo::podeAcessarNucleo($uid, (int) $linha['nucleo_id'])) return true;
        }
        return false;
    }

    private function buscar(string $sql, array $params): array
    {
        $stmt = Database::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function negar(int $codigo): never
    {
        http_response_code($codigo);
        require_once ROOT_PATH . '/app/views/errors/404.php';
        exit;
    }
}

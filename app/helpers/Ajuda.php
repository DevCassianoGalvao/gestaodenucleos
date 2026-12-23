<?php

/** Central de ajuda: lê app/ajuda/artigos.php e mostra a cada pessoa só o que faz parte do acesso dela. */
class Ajuda
{
    public static function dados(): array
    {
        static $d = null;
        return $d ??= require ROOT_PATH . '/app/ajuda/artigos.php';
    }

    /** @return array<string, array> slug => artigo; 'orienta' marca telas de outro perfil, que a gestão lê para orientar. */
    public static function visiveis(): array
    {
        $perfil = Auth::perfil();
        $gestao = in_array($perfil, ['super_admin', 'gestor'], true);
        $uid    = (int) Auth::id();
        $eu     = $gestao && Operacional::ehMonitor() ? 'monitor' : $perfil;
        $equipe = $gestao && $eu !== 'monitor' && Permissao::has($uid, 'equipe.visualizar');
        $lista  = [];
        foreach (self::dados()['artigos'] as $slug => $a) {
            $para = $a['para'] ?? [];
            $perm = $a['perm'] ?? [];
            $meu  = (!$para && !$perm) || in_array($eu, $para, true)
                || ($gestao && array_filter($perm, fn($p) => Permissao::has($uid, $p)));
            if ($meu) $lista[$slug] = $a;
            elseif ($equipe && $para) $lista[$slug] = ['orienta' => in_array('professor', $para, true) ? 'Tela do professor' : ($para === ['aluno'] ? 'Tela do aluno' : 'Tela do monitor')] + $a;
        }
        return $lista;
    }

    /** **negrito** do texto dos artigos em HTML já escapado. */
    public static function html(string $t): string
    {
        return preg_replace('/\*\*(.+?)\*\*/u', '<b>$1</b>', Security::esc($t));
    }
}

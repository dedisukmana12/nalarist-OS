<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Ownership boundaries for teacher-authored curriculum artifacts.
 */
class Kurikulum_authorization
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    public function period(): array
    {
        $tp = $this->ci->dashboard ? $this->ci->dashboard->getTahunActive() : null;
        $smt = $this->ci->dashboard ? $this->ci->dashboard->getSemesterActive() : null;
        return [
            'id_tp' => $tp ? (int)$tp->id_tp : 0,
            'id_smt' => $smt ? (int)$smt->id_smt : 0,
            'tahun' => $tp ? $tp->tahun : null,
            'semester' => $smt ? ($smt->nama_smt ?? $smt->smt) : null,
        ];
    }

    public function manager($user): bool
    {
        return (bool)$this->ci->api_policy->can('kurikulum', 'manage', $user);
    }

    public function guruId($user): int
    {
        $context = $this->ci->api_policy->forUser($user);
        return (int)($context['guru']->id_guru ?? 0);
    }

    public function ownsPerangkat($user, $row): bool
    {
        if ($this->manager($user)) return (bool)$row;
        $guruId = $this->guruId($user);
        return $row && $guruId > 0 && (int)($row->id_guru ?? 0) === $guruId;
    }

    public function ownsMgmp($user, $row): bool
    {
        if ($this->manager($user)) return (bool)$row;
        $guruId = $this->guruId($user);
        return $row && $guruId > 0 && (int)($row->id_guru ?? 0) === $guruId;
    }
}

<?php

namespace Tests\Concerns;

use App\Models\Blok;
use App\Models\Cohort;
use App\Models\Feedbackmoment;
use App\Models\Leerlijn;
use App\Models\Module;
use App\Models\ModuleVersie;
use App\Models\Opleiding;
use App\Models\Team;
use App\Models\Uitvoer;
use App\Models\User;
use App\Models\Vak;
use App\Models\VakInUitvoer;

/**
 * The records created by CreatesCurriculum::createCurriculum().
 */
class Curriculum
{
    public User $user;

    public Team $team;

    public Opleiding $opleiding;

    public Blok $blok;

    public Cohort $cohort;

    public Uitvoer $uitvoer;

    public Vak $vak;

    public VakInUitvoer $vakInUitvoer;

    public Leerlijn $leerlijn;

    public Module $module;

    public ModuleVersie $versie;

    public Feedbackmoment $feedbackmoment;
}

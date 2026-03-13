<?php

namespace Molbal\ComfyClient\Enums;

enum Scheduler: string
{
    case SIMPLE = 'simple';
    case SGM_UNIFORM = 'sgm_uniform';
    case KARRAS = 'karras';
    case EXPONENTIAL = 'exponential';
    case DDIM_UNIFORM = 'ddim_uniform';
    case BETA = 'beta';
    case NORMAL = 'normal';
    case LINEAR_QUADRATIC = 'linear_quadratic';
    case KL_OPTIMAL = 'kl_optimal';
}

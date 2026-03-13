<?php

namespace Molbal\ComfyClient\Enums;

enum Sampler: string
{
    case EULER = 'euler';
    case EULER_CFG_PP = 'euler_cfg_pp';
    case EULER_ANCESTRAL = 'euler_ancestral';
    case EULER_ANCESTRAL_CFG_PP = 'euler_ancestral_cfg_pp';
    case HEUN = 'heun';
    case HEUNPP2 = 'heunpp2';
    case EXP_HEUN_2_X0 = 'exp_heun_2_x0';
    case EXP_HEUN_2_X0_SDE = 'exp_heun_2_x0_sde';
    case DPM_2 = 'dpm_2';
    case DPM_2_ANCESTRAL = 'dpm_2_ancestral';
    case LMS = 'lms';
    case DPM_FAST = 'dpm_fast';
    case DPM_ADAPTIVE = 'dpm_adaptive';
    case DPMPP_2S_ANCESTRAL = 'dpmpp_2s_ancestral';
    case DPMPP_2S_ANCESTRAL_CFG_PP = 'dpmpp_2s_ancestral_cfg_pp';
    case DPMPP_SDE = 'dpmpp_sde';
    case DPMPP_SDE_GPU = 'dpmpp_sde_gpu';
    case DPMPP_2M = 'dpmpp_2m';
    case DPMPP_2M_CFG_PP = 'dpmpp_2m_cfg_pp';
    case DPMPP_2M_SDE = 'dpmpp_2m_sde';
    case DPMPP_2M_SDE_GPU = 'dpmpp_2m_sde_gpu';
    case DPMPP_2M_SDE_HEUN = 'dpmpp_2m_sde_heun';
    case DPMPP_2M_SDE_HEUN_GPU = 'dpmpp_2m_sde_heun_gpu';
    case DPMPP_3M_SDE = 'dpmpp_3m_sde';
    case DPMPP_3M_SDE_GPU = 'dpmpp_3m_sde_gpu';
    case DDPM = 'ddpm';
    case LCM = 'lcm';
    case IPNDM = 'ipndm';
    case IPNDM_V = 'ipndm_v';
    case DEIS = 'deis';
    case RES_MULTISTEP = 'res_multistep';
    case RES_MULTISTEP_CFG_PP = 'res_multistep_cfg_pp';
    case RES_MULTISTEP_ANCESTRAL = 'res_multistep_ancestral';
    case RES_MULTISTEP_ANCESTRAL_CFG_PP = 'res_multistep_ancestral_cfg_pp';
    case GRADIENT_ESTIMATION = 'gradient_estimation';
    case GRADIENT_ESTIMATION_CFG_PP = 'gradient_estimation_cfg_pp';
    case ER_SDE = 'er_sde';
    case SEEDS_2 = 'seeds_2';
    case SEEDS_3 = 'seeds_3';
    case SA_SOLVER = 'sa_solver';
    case SA_SOLVER_PECE = 'sa_solver_pece';
    case DDIM = 'ddim';
    case UNI_PC = 'uni_pc';
    case UNI_PC_BH2 = 'uni_pc_bh2';
}

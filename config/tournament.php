<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Competition Rule Engine (GTF)
    |--------------------------------------------------------------------------
    |
    | 每个比赛项目使用一套规则。Bout 通过 rule_key 引用对应规则。
    | 规则只描述参数，评分逻辑由 Service 层根据 discipline 执行。
    |
    */

    'default_rule' => 'sparring_gtf',

    'rules' => [

        'sparring_gtf' => [
            'discipline' => 'sparring',
            'scoring' => 'tap_count',           // 普通裁判每次有效技术 +1
            'judges' => (int) env('GTF_SPARRING_JUDGES', 4),
            'round_seconds' => 90,              // 1 回合 × 90 秒，暂停制计时
            'rounds' => 1,
            'rest_seconds' => 60,               // 同一选手连续比赛时的回合间休息
            'warnings_per_deduction' => 3,      // 3 次警告扣 1 分
            'deduction_per_group' => 1,
            'foul_deduction' => 1,              // 每次犯规扣 1 分
            'tie_break' => 'chef_golden_kick',  // 平局由 Chef 裁定 Golden Kick
        ],

        'pattern_gtf' => [
            'discipline' => 'pattern',
            'scoring' => 'overall_list',        // 裁判从固定档位中选择总分
            'judges' => (int) env('GTF_PATTERN_JUDGES', 4),
            'allowed_scores' => [0, 4, 4.5, 5, 5.5, 6, 6.5, 7, 7.5, 8, 8.5, 9, 9.5],
            'top_n' => 3,                       // 按总分取前三名
            'playoff_on_tie_in_top_n' => true,  // 前三名有同分则加赛一场
        ],

        'team_sparring_gtf' => [
            'discipline' => 'team',             // 个人分数计算，团体 3 场 2 胜
            'bouts' => 3,
            'wins_needed' => 2,
        ],

    ],

    'age_groups' => [
        ['label' => 'Cadet', 'min' => 12, 'max' => 14],
        ['label' => 'Junior', 'min' => 15, 'max' => 17],
        ['label' => 'Senior', 'min' => 18, 'max' => null],
    ],

];

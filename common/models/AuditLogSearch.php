<?php

namespace common\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;

/**
 * AuditLogSearch represents the model behind the search form of `common\models\AuditLog`.
 */
class AuditLogSearch extends AuditLog
{
    public $date_from;
    public $date_to;
    public $date_range;
    public $username;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'tenant_id', 'user_id', 'model_id', 'created_at'], 'integer'],
            [['action', 'model_class', 'changes', 'ip_address', 'user_agent', 'date_from', 'date_to', 'date_range', 'username'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     *
     * @return ActiveDataProvider
     */
    public function searchWithProvider($params)
    {
        $query = AuditLog::find()->with(['user', 'tenant']);

        // Add tenant isolation if user is not system admin
        if (!\Yii::$app->user->isGuest && property_exists(\Yii::$app->user->identity, 'tenant_id')) {
            $query->andWhere(['tenant_id' => \Yii::$app->user->identity->tenant_id]);
        }

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
            'sort' => [
                'defaultOrder' => ['created_at' => SORT_DESC],
                'attributes' => [
                    'id',
                    'created_at',
                    'action',
                    'model_class',
                    'model_id',
                    'ip_address',
                    'user_id',
                ],
            ],
            'pagination' => [
                'pageSize' => 20,
            ],
        ]);

        $this->load($params);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'tenant_id' => $this->tenant_id,
            'user_id' => $this->user_id,
            'model_id' => $this->model_id,
        ]);

        $query->andFilterWhere(['like', 'action', $this->action])
            ->andFilterWhere(['like', 'model_class', $this->model_class])
            ->andFilterWhere(['like', 'changes', $this->changes])
            ->andFilterWhere(['like', 'ip_address', $this->ip_address])
            ->andFilterWhere(['like', 'user_agent', $this->user_agent]);

        // Handle date range filtering
        if (!empty($this->date_range)) {
            $this->applyDateRangeFilter($query);
        } elseif (!empty($this->date_from) || !empty($this->date_to)) {
            if (!empty($this->date_from)) {
                $query->andWhere(['>=', 'created_at', strtotime($this->date_from)]);
            }
            if (!empty($this->date_to)) {
                $query->andWhere(['<=', 'created_at', strtotime($this->date_to) + 86399]);
            }
        }

        // Handle username filtering
        if (!empty($this->username)) {
            $query->joinWith('user')
                ->andFilterWhere(['like', 'user.username', $this->username]);
        }

        return $dataProvider;
    }

    /**
     * Apply predefined date range filters
     *
     * @param \yii\db\ActiveQuery $query
     */
    protected function applyDateRangeFilter($query)
    {
        $now = time();
        
        switch ($this->date_range) {
            case 'today':
                $startOfDay = strtotime('today');
                $endOfDay = strtotime('tomorrow') - 1;
                $query->andWhere(['between', 'created_at', $startOfDay, $endOfDay]);
                break;
                
            case 'yesterday':
                $startOfYesterday = strtotime('yesterday');
                $endOfYesterday = strtotime('today') - 1;
                $query->andWhere(['between', 'created_at', $startOfYesterday, $endOfYesterday]);
                break;
                
            case 'week':
                $startOfWeek = strtotime('monday this week');
                $query->andWhere(['>=', 'created_at', $startOfWeek]);
                break;
                
            case 'month':
                $startOfMonth = strtotime('first day of this month');
                $query->andWhere(['>=', 'created_at', $startOfMonth]);
                break;
                
            case 'last_week':
                $startOfLastWeek = strtotime('monday last week');
                $endOfLastWeek = strtotime('sunday last week') + 86399;
                $query->andWhere(['between', 'created_at', $startOfLastWeek, $endOfLastWeek]);
                break;
                
            case 'last_month':
                $startOfLastMonth = strtotime('first day of last month');
                $endOfLastMonth = strtotime('last day of last month') + 86399;
                $query->andWhere(['between', 'created_at', $startOfLastMonth, $endOfLastMonth]);
                break;
        }
    }

    /**
     * Get statistics for the current search
     *
     * @return array
     */
    public function getStatistics()
    {
        $query = AuditLog::find();
        
        // Apply tenant isolation
        if (!\Yii::$app->user->isGuest && property_exists(\Yii::$app->user->identity, 'tenant_id')) {
            $query->andWhere(['tenant_id' => \Yii::$app->user->identity->tenant_id]);
        }

        $total = $query->count();
        
        $today = strtotime('today');
        $todayCount = (clone $query)->andWhere(['>=', 'created_at', $today])->count();
        
        $thisWeek = strtotime('monday this week');
        $weekCount = (clone $query)->andWhere(['>=', 'created_at', $thisWeek])->count();
        
        $activeUsers = (clone $query)
            ->andWhere(['>=', 'created_at', $today])
            ->andWhere(['IS NOT', 'user_id', null])
            ->select('user_id')
            ->distinct()
            ->count();

        return [
            'total' => $total,
            'today' => $todayCount,
            'week' => $weekCount,
            'active_users' => $activeUsers,
        ];
    }

    /**
     * Get action distribution for charts
     *
     * @return array
     */
    public function getActionDistribution()
    {
        $query = AuditLog::find()
            ->select(['action', 'COUNT(*) as count'])
            ->groupBy('action');
            
        // Apply tenant isolation
        if (!\Yii::$app->user->isGuest && property_exists(\Yii::$app->user->identity, 'tenant_id')) {
            $query->andWhere(['tenant_id' => \Yii::$app->user->identity->tenant_id]);
        }

        return $query->asArray()->all();
    }

    /**
     * Get users list for filter dropdown
     *
     * @return array
     */
    public function getUsersList()
    {
        $query = User::find()->select(['id', 'username']);
        
        // Apply tenant isolation
        if (!\Yii::$app->user->isGuest && property_exists(\Yii::$app->user->identity, 'tenant_id')) {
            $query->andWhere(['tenant_id' => \Yii::$app->user->identity->tenant_id]);
        }

        return $query->indexBy('id')->column();
    }
}
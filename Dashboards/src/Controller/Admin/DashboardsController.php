<?php

namespace Croogo\Dashboards\Controller\Admin;

use Cake\Core\Exception\Exception;
use Cake\Event\Event;
use Cake\Utility\Hash;
use Cake\ORM\TableRegistry;
use Cake\Core\Configure;
use Cake\Datasource\ConnectionManager;


/**
 * Dashboards Controller
 *
 * @category Controller
 * @package  Croogo.Dashboards.Controller
 * @version  2.2
 * @author   Walther Lalk <emailme@waltherlalk.com>
 * @license  http://www.opensource.org/licenses/mit-license.php The MIT License
 * @link     http://www.croogo.org
 */
class DashboardsController extends AppController
{

    public function beforeFilter(Event $event)
    {
        parent::beforeFilter($event);

        if ($event->getSubject()->request->getParam('action') === 'save') {
            $this->components()->unload('Security');
        }
    }

    /**
     * {@inheritDoc}
     *
     * Load the dashboards helper
     */
    public function beforeRender(Event $event)
    {
        parent::beforeRender($event);

        $this->viewBuilder()->setHelpers([
            'Croogo/Dashboards.Dashboards',
        ]);
    }

    /**
     * Dashboard index
     *
     * @return void
     */
    public function index()
    {
        $query = $this->Dashboards->find()
            ->where([
                'user_id' => $this->Auth->user('id')
            ])
            ->order(['column' => 'asc', 'weight' => 'asc']);
        $dashboards = $this->paginate($query);

        $this->set(compact('dashboards'));
    }

    /**
     * Admin dashboard
     *
     * @return void
     */
    public function dashboard()
    {
        $boxesForDashboard = $this->Dashboards->find('all')->select([
            'id',
            'alias',
            'collapsed',
            'status',
            'column',
            'weight',
        ])->where([
            'user_id' => $this->Auth->user('id'),
        ])->order([
            'weight',
        ]);
        $this->set('boxes_for_dashboard', $boxesForDashboard);


        $setting = TableRegistry::getTableLocator()->get('settings');
        $settings = $setting
            ->find()
            ->where(['`key`' => 'Site.selectedSession'])
            ->toArray();
        $selectedSessionsArray = json_decode($settings[0]['value']);

        $genders = [
            'Total' => 0,
            'Male' => 0,
            'Female' => 0,
        ];

        $religion = [
            'Islam' => 0,
            'Hindu' => 0,
            'Christian' => 0,
            'Buddhist' => 0,
        ];

        $groups = [
            'Science' => 0,
            'Humanities' => 0,
            'Commerce' => 0,
        ];
        $quota = [
            'Freedom Fighter' => 0,
            'Tribal' => 0,
            'Disabled' => 0,
            'Orphan' => 0,
        ];




        $studentsTable = TableRegistry::getTableLocator()->get('scms_students');
        $allStudents = $studentsTable
            ->find()
            ->select([
                'group_id' => 'sc.group_id',
                'student_cycle_id' => 'sc.student_cycle_id',
                'level_name' => 'scms_levels.level_name',
                'shift_name' => 'hr_shift.shift_name',
                'section_name' => 'scms_sections.section_name'
            ])
            ->join([
                'sc' => [
                    'table' => 'scms_student_cycle',
                    'type' => 'LEFT',
                    'conditions' => [
                        'sc.student_id = scms_students.student_id',
                        'sc.session_id = scms_students.session_id',
                        'sc.level_id = scms_students.level_id',
                    ],
                ],
                'hr_shift' => [
                    'table' => 'hr_shift',
                    'type' => 'LEFT',
                    'conditions' => [
                        'sc.shift_id = hr_shift.shift_id',
                    ],
                ],
                'scms_levels' => [
                    'table' => 'scms_levels',
                    'type' => 'LEFT',
                    'conditions' => [
                        'scms_students.level_id = scms_levels.level_id',
                    ],
                ],
                'scms_sections' => [
                    'table' => 'scms_sections',
                    'type' => 'LEFT',
                    'conditions' => [
                        'sc.section_id = scms_sections.section_id',
                    ],
                ],
            ])
            ->where(['status' => 1])
            ->where(['scms_students.level_id is NOT NULL'])
            ->where(['sc.shift_id is NOT NULL'])
            ->where(['sc.section_id is NOT NULL'])
            ->where(['scms_students.session_id IN' => $selectedSessionsArray])
            ->enableAutoFields(true)
            ->enableHydration(false)
            ->toArray();
        $studentCounts = array();
        $inital['class_total'] = 0;
        $inital['gender']['Male'] = 0;
        $inital['gender']['Female'] = 0;
        $inital['religion']['Islam'] = 0;
        $inital['religion']['Hindu'] = 0;
        $inital['religion']['Christian'] = 0;
        $inital['religion']['Buddhist'] = 0;
        $inital['quota']['freedom_fighter'] = 0;
        $inital['quota']['tribal'] = 0;
        $inital['quota']['orphan'] = 0;
        $inital['quota']['disabled'] = 0;
        $inital['group']['Science'] = 0;
        $inital['group']['Humanities'] = 0;
        $inital['group']['Commerce'] = 0;
        $inital['section_total'] = 0;
        $class_total = array();
        foreach ($allStudents as $allStudent) {
            if (!isset($studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']])) {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']] = $inital;
            }
            if (!isset($class_total[$allStudent['level_name']])) {
                $class_total[$allStudent['level_name']] = 1;
            } else {
                $class_total[$allStudent['level_name']]++;
            }

            $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['section_total']++;
            if ($allStudent['religion'] == 'Islam') {
                $religion['Islam']++;
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['religion']['Islam']++;
            } else if ($allStudent['religion'] == 'Hindu') {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['religion']['Hindu']++;
                $religion['Hindu']++;
            } else if ($allStudent['religion'] == 'Christian') {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['religion']['Christian']++;
                $religion['Christian']++;
            } else {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['religion']['Buddhist']++;
                $religion['Buddhist']++;
            }

            if ($allStudent['group_id'] == 1) {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['group']['Science']++;
                $groups['Science']++;
            } else if ($allStudent['group_id'] == 2) {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['group']['Humanities']++;
                $groups['Humanities']++;
            } else if ($allStudent['group_id'] == 3) {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['group']['Commerce']++;
                $groups['Commerce']++;
            }
            if ($allStudent['gender'] == 'Male') {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['gender']['Male']++;
                $genders['Male']++;
            } else {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['gender']['Female']++;
                $genders['Female']++;
            }

            if ($allStudent['freedom_fighter'] == 'Yes') {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['quota']['freedom_fighter']++;
                $quota['Freedom Fighter']++;
            }
            if ($allStudent['tribal'] == 'Yes') {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['quota']['tribal']++;
                $quota['Tribal']++;
            }
            if ($allStudent['orphan'] == 'Yes') {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['quota']['orphan']++;
                $quota['Orphan']++;
            }
            if ($allStudent['disabled'] == 'Yes') {
                $studentCounts[$allStudent['level_name']][$allStudent['shift_name']][$allStudent['section_name']]['quota']['disabled']++;
                $quota['Disabled']++;
            }
        }

        foreach ($studentCounts as $class_name => $studentCountShifts) {
            foreach ($studentCountShifts as $shift_name => $studentCountsections) {
                foreach ($studentCountsections as $section_name => $studentCountsection) {
                    $studentCounts[$class_name][$shift_name][$section_name]['class_total']=$class_total[$class_name];
                }
            }
        }
        $genders['Total'] = $genders['Female'] + $genders['Male'];
        $this->set('studentCounts', $studentCounts);

        $groupCounts = json_encode($groups); ##SHowing the values only
        $this->set('groupCounts', $groupCounts);
        $genderStats = json_encode($genders); ##SHowing the values only
        $this->set('genderStats', $genderStats);
        $religionCounts = json_encode($religion); ##SHowing the values only
        $this->set('religionCounts', $religionCounts);
        $quotaCounts = json_encode($quota); ##SHowing the values only
        $this->set('quotaCounts', $quotaCounts);





        ### ATTENDANCE SUMMARY STATISTICS FOR DASHBOARD @SHIHAB
        $studentAttendanceTable = TableRegistry::getTableLocator()->get('scms_attendance');
        $studentsTable = TableRegistry::getTableLocator()->get('scms_students');
        $levelTable = TableRegistry::getTableLocator()->get('scms_levels');
        $levels = $levelTable->find()->toArray();

        $attendanceCount = [];
        $studentCount = $class_total;

        $date = date('Y-m-d');

        foreach ($levels as $key => $level) {

            $studentAttendance = $studentAttendanceTable
                ->find()
                ->where(['date' => $date])
                ->where(['scms_student_cycle.level_id' => $level->level_id])
                ->select([
                    'level_id' => 'scms_student_cycle.level_id',
                ])
                ->join([
                    'scms_student_cycle' => [
                        'table' => 'scms_student_cycle',
                        'type' => 'LEFT',
                        'conditions' => ['scms_student_cycle.student_cycle_id = scms_attendance.student_cycle_id'],
                    ]
                ])
                ->enableAutoFields(true)
                ->enableHydration(false)
                ->count();
            $attendanceCount[$level->level_name] = $studentAttendance;
        }
        $classWiseTotal = json_encode($studentCount);
        $this->set('classWiseTotal', $classWiseTotal);

        $presentPerClass = json_encode($attendanceCount);
        $this->set('presentPerClass', $presentPerClass);
        $firstDayOfMonth = date('Y-m-01');
        $lastDayOfMonth = date('Y-m-t');

        $query = $studentAttendanceTable->find();
        $query
            ->select([
                'date',
                'count' => $query->func()->count('*')
            ])
            ->where([
                'date >=' => $firstDayOfMonth,
                'date <=' => $lastDayOfMonth
            ])
            ->group('date')
            ->enableAutoFields(true)
            ->enableHydration(false)
            ->count();
        $results = $query->toArray();


        // Create an associative array to hold the results, initialized with zeros for all days of the month
        $attendanceData = [];
        $currentDate = strtotime($firstDayOfMonth);

        while ($currentDate <= strtotime($lastDayOfMonth)) {
            $dateString = date('Y-m-d', $currentDate);
            $attendanceData[$dateString] = 0;
            $currentDate = strtotime('+1 day', $currentDate);
        }


        // Fill in the actual attendance counts from the query results
        foreach ($results as $result) {
            $date = $result['date']->format('Y-m-d'); // Convert the DateTime object to a string in the desired format
            $count = $result['count'];

            // Update the attendance count for the corresponding date in the $attendanceData array
            if (isset($attendanceData[$date])) {
                $attendanceData[$date] = $count;
            }
        }



        $monthlyAttendance = json_encode($attendanceData);
        $this->set('monthlyAttendance', $monthlyAttendance);

        ###QUICK LINK MANAGEMENT BOXES
        $buttonsTable = TableRegistry::getTableLocator()->get('cms_quicklink');
        $buttons = $buttonsTable->find()
            ->order(['button_order' => 'ASC'])
            ->toArray();
        // numeric sort order to the existing query result
        usort($buttons, function ($a, $b) {
            return $a->button_order - $b->button_order;
        });
        $this->set('buttons', $buttons);
        ### ACCOUNTS STATISTICS FOR DASHBOARD @SHIHAB
        $banksTable = TableRegistry::getTableLocator()->get('acc_banks');
        $banks = $banksTable
            ->find()
            ->order([
                'bank_balance' => 'ASC',
            ])
            ->enableAutoFields(true)
            ->enableHydration(false)
            ->toArray();

        $bankBalance = [];
        $totalBalance = 0; // Initialize total balance

        foreach ($banks as $bank) {
            $bankBalance[$bank['bank_name']] = $bank['bank_balance'];
            $totalBalance += $bank['bank_balance']; // Accumulate total balance
        }
        $bankBalance['Total'] = $totalBalance; // Assign total balance to 'Total' key
        $bankBalance = json_encode($bankBalance); // Showing the values only
        $this->set('banks', $bankBalance);




        // ALL TIME TOTAL STATISTICS
        $voucherTable = TableRegistry::getTableLocator()->get('acc_vouchers');
        $vouchers = $voucherTable
            ->find()
            ->enableAutoFields(true)
            ->enableHydration(false)
            ->toArray();

        $totalAmount = 0;
        $totalPayment = 0;

        foreach ($vouchers as $voucher) {
            $totalAmount += $voucher['amount'];
            $totalPayment += $voucher['payment_amount'];
        }

        $totalDue = $totalAmount - $totalPayment;

        $totalsArray = [
            "Total Billed" => $totalAmount,
            "Total Paid" => $totalPayment,
            "Due" => $totalDue,
        ];

        $totalsArray = json_encode($totalsArray); ##SHowing the values only
        $this->set('amounts', $totalsArray);



        //Daily TOTAL STATISTICS
        $todayVouchers = $voucherTable
            ->find()
            ->where([
                'DATE(create_date)' => date('Y-m-d')
            ])
            ->enableAutoFields(true)
            ->enableHydration(false)
            ->toArray();

        $totalAmountDay = 0;
        $totalPaymentDay = 0;

        foreach ($todayVouchers  as $tvoucher) {
            $totalAmountDay += $tvoucher['amount'];
            $totalPaymentDay += $tvoucher['payment_amount'];
        }

        $totalDueDay = $totalAmountDay - $totalPaymentDay;

        $totalDaysArray = [
            "Total Billed" => $totalAmountDay,
            "Total Paid" => $totalPaymentDay,
            "Due" => $totalDueDay,
        ];
        $totalDaysArray = json_encode($totalDaysArray); ##SHowing the values only
        $this->set('dailyAmounts', $totalDaysArray);



        // Get the first and last day of the current month
        $firstDayOfMonth = date('Y-m-01');
        $lastDayOfMonth = date('Y-m-t');

        // Fetch vouchers created within the current month
        $currentMonthVouchers = $voucherTable
            ->find()
            ->where(function ($exp) use ($firstDayOfMonth, $lastDayOfMonth) {
                return $exp->between('create_date', $firstDayOfMonth, $lastDayOfMonth);
            })
            ->enableAutoFields(true)
            ->enableHydration(false)
            ->toArray();

        // Initialize variables to hold totals
        $totalAmountMonth = 0;
        $totalPaymentMonth = 0;

        // Loop through vouchers to calculate totals for the month
        foreach ($currentMonthVouchers as $voucher) {
            $totalAmountMonth += $voucher['amount'];
            $totalPaymentMonth += $voucher['payment_amount'];
        }

        // Calculate total due for the month
        $totalDueMonth = $totalAmountMonth - $totalPaymentMonth;

        // Create an array with the totals for the month
        $totalMonthArray = [
            "Total Billed" => $totalAmountMonth,
            "Total Paid" => $totalPaymentMonth,
            "Due" => $totalDueMonth,
        ];

        // Convert the array to JSON if needed
        $totalMonthArray = json_encode($totalMonthArray);

        // Set the statistics data for the current month
        $this->set('monthlyAmounts', $totalMonthArray);


        $voucherTable = TableRegistry::getTableLocator()->get('acc_vouchers');
        $query = $voucherTable->find()
            ->select([
                'level_id',
                'level_name' => 'lvl.level_name',
                'total_amount' => $query->func()->sum('amount'),
                'total_payment' => $query->func()->sum('payment_amount')
            ])
            ->where(['deleted' => 0])
            ->group(['acc_vouchers.level_id'])
            ->join([
                'lvl' => [
                    'table' => 'scms_levels',
                    'type' => 'LEFT',
                    'conditions' => ['lvl.level_id = acc_vouchers.level_id'],
                ]
            ]);

        $vouchers = $query->toArray();

        $totalBilled = [];
        $totalPaid = [];

        foreach ($vouchers as $voucher) {
            $levelId = $voucher['level_name'];
            $totalAmount = $voucher['total_amount'] ?: 0;
            $totalPayment = $voucher['total_payment'] ?: 0;
            $totalDue = $totalAmount - $totalPayment;

            $totalBilled[$levelId] = $totalAmount;
            $totalPaid[$levelId] = $totalPayment;
        }
        $totalBilled = json_encode($totalBilled);
        $this->set('totalBilled', $totalBilled);

        $totalPaid = json_encode($totalPaid);
        $this->set('totalPaid', $totalPaid);
    }

    /**
     * Saves dashboard setting
     *
     * @throws \Cake\Core\Exception\Exception
     * @return void
     */
    public function save()
    {
        $userId = $this->Auth->user('id');
        if (!$userId) {
            throw new Exception('You must be logged in');
        }
        $data = Hash::insert($this->getRequest()->data['dashboard'], '{n}.user_id', $userId);
        $dashboardIds = array_filter(Hash::extract($data, '{n}.id'));
        $query = $this->Dashboards->find();
        if ($dashboardIds) {
            $query->where(['id IN' => $dashboardIds]);
        }
        $entities = $query->toArray();
        $patched = $this->Dashboards->patchEntities($entities, $data);
        $this->Dashboards->connection()->getDriver()->enableAutoQuoting();
        $results = $this->Dashboards->saveMany($patched);
        $this->set(compact('results'));
        $this->set('_serialize', 'results');
    }

    /**
     * Delete a dashboard
     *
     * @param int $id Dashboard id
     * @return \Cake\Http\Response|void
     */
    public function delete($id = null)
    {
        if (!$id) {
            $this->Flash->error(__d('croogo', 'Invalid id for Dashboard'));

            return $this->redirect(['action' => 'index']);
        }
        $entity = $this->Dashboards->get($id);
        if ($this->Dashboards->delete($entity)) {
            $this->Flash->success(__d('croogo', 'Dashboard deleted'));

            return $this->redirect($this->referer());
        }
    }

    /**
     * Toggle dashboard status
     *
     * @param int $id Dashboard id
     * @param int $status Status
     * @return void
     */
    public function toggle($id = null, $status = null)
    {
        $this->Croogo->fieldToggle($this->Dashboards, $id, $status);
    }

    /**
     * Admin moveup
     *
     * @param int $id Dashboard Id
     * @param int $step Step
     * @return \Cake\Http\Response|void
     */
    public function moveup($id, $step = 1)
    {
        $dashboard = $this->Dashboards->get($id);
        $dashboard->weight = $dashboard->weight - $step;
        if ($this->Dashboards->save($dashboard)) {
            $this->Flash->success(__d('croogo', 'Moved up successfully'));
        } else {
            $this->Flash->error(__d('croogo', 'Could not move up'));
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Admin movedown
     *
     * @param int $id Dashboard Id
     * @param int $step Step
     * @return \Cake\Http\Response|void
     */
    public function movedown($id, $step = 1)
    {
        $dashboard = $this->Dashboards->get($id);
        $dashboard->weight = $dashboard->weight + $step;
        if ($this->Dashboards->save($dashboard)) {
            $this->Flash->success(__d('croogo', 'Moved down successfully'));
        } else {
            $this->Flash->error(__d('croogo', 'Could not move down'));
        }

        return $this->redirect(['action' => 'index']);
    }
}

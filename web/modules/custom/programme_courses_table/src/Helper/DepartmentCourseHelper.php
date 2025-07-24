<?php

namespace Drupal\programme_courses_table\Helper;

use Drupal\node\Entity\Node;
use Drupal\taxonomy\Entity\Term;

/**
 * Provides helper methods to fetch department-wise courses.
 */
class DepartmentCourseHelper {

    /**
     * Get courses grouped by department → programme type → programme name → semester.
     *
     * @param int $department_nid
     *   The node ID of the Department.
     * @param string $view_mode
     *   'accordion' or 'tabs'
     *
     * @return array
     *   Render array of grouped courses.
     */
    public static function getDepartmentWiseCourses($department_nids, $view_mode = 'accordion') {
        if (!is_array($department_nids)) {
            $department_nids = [$department_nids];
        }

        // 1. Query all academic_course nodes for these departments.
        $course_nids = \Drupal::entityQuery('node')
            ->condition('type', 'academic_course')
            ->condition('status', 1)
            ->condition('field_department_name', $department_nids, 'IN')
            ->accessCheck(TRUE)
            ->execute();

        $courses = !empty($course_nids) ? Node::loadMultiple($course_nids) : [];

        // 2. Group by programme type, then programme name, then semester.
        $grouped = [];
        foreach ($courses as $course) {
            if ($course->hasField('field_programme_name') && !$course->get('field_programme_name')->isEmpty()) {
                $programme_id = $course->get('field_programme_name')->target_id;
                $programme = Node::load($programme_id);
                if (!$programme) continue;

                $programme_type = $programme->hasField('field_programme_type') && !$programme->get('field_programme_type')->isEmpty()
                    ? Term::load($programme->get('field_programme_type')->target_id)->label()
                    : 'N/A';
                $programme_name = $programme->label();

                if ($course->hasField('field_semester') && !$course->get('field_semester')->isEmpty()) {
                    foreach ($course->get('field_semester')->getValue() as $item) {
                        $semester_id = $item['target_id'];

                        $subject_code = $course->hasField('field_subject_code') && !$course->get('field_subject_code')->isEmpty()
                            ? $course->get('field_subject_code')->value
                            : 'N/A';

                        $field_l = $course->hasField('field_l') && !$course->get('field_l')->isEmpty()
                            ? $course->get('field_l')->value
                            : 'N/A';

                        $field_t = $course->hasField('field_t') && !$course->get('field_t')->isEmpty()
                            ? $course->get('field_t')->value
                            : 'N/A';

                        $field_p = $course->hasField('field_p') && !$course->get('field_p')->isEmpty()
                            ? $course->get('field_p')->value
                            : 'N/A';

                        $field_c = $course->hasField('field_c') && !$course->get('field_c')->isEmpty()
                            ? $course->get('field_c')->value
                            : 'N/A';

                        $course_link = $course->toUrl()->toString();
                        $course_link_with_programme = $course_link . '/?pid=' . $programme_id;

                        $grouped[$programme_type][$programme_name][$programme_id][$semester_id][] = [
                            'title' => $course->label(),
                            'link' => $course_link_with_programme,
                            'subject_code' => $subject_code,
                            'field_l' => $field_l,
                            'field_t' => $field_t,
                            'field_p' => $field_p,
                            'field_c' => $field_c,
                            'show_detail_page' => $course->hasField('field_show_detail_page') && !$course->get('field_show_detail_page')->isEmpty()
                                ? $course->get('field_show_detail_page')->value
                                : '',
                        ];
                    }
                }
            }
        }

        // 3. Render: Programme Type accordion > Programme Name accordion > Semester tabs
        $render = [
            '#markup' => '',
        ];

        if (!empty($grouped)) {
            $ptype_acc_id = 'ptype-accordion-' . uniqid();
            $render['#markup'] .= '<div class="accordion" id="' . $ptype_acc_id . '">';
            $ptype_idx = 0;
            foreach ($grouped as $ptype => $programmes) {
                $ptype_collapse_id = 'ptype-collapse-' . $ptype_idx . '-' . uniqid();
                // Programme Type Accordion Header
                $render['#markup'] .= '
                    <div class="accordion-item">
                        <h2 class="accordion-header" id="heading-ptype-' . $ptype_idx . '">
                            <a class="accordion-button ' . ($ptype_idx == 0 ? '' : 'collapsed') . '" data-bs-toggle="collapse" href="#' . $ptype_collapse_id . '" role="button" aria-expanded="' . ($ptype_idx == 0 ? 'true' : 'false') . '" aria-controls="' . $ptype_collapse_id . '">
                                ' . $ptype . '
                            </a>
                        </h2>
                        <div id="' . $ptype_collapse_id . '" class="accordion-collapse collapse ' . ($ptype_idx == 0 ? 'show' : '') . '" aria-labelledby="heading-ptype-' . $ptype_idx . '" data-bs-parent="#' . $ptype_acc_id . '">
                            <div class="accordion-body">
                ';
                // Programme Name accordion
                $pname_acc_id = 'pname-accordion-' . uniqid();
                $render['#markup'] .= '<div class="accordion" id="' . $pname_acc_id . '">';
                $pname_idx = 0;
                foreach ($programmes as $pname => $programme_ids) {
                    foreach ($programme_ids as $programme_id => $semesters) {
                        $pname_collapse_id = 'pname-collapse-' . $ptype_idx . '-' . $pname_idx . '-' . uniqid();
                        // Programme Name Accordion Header
                        $render['#markup'] .= '
                            <div class="accordion-item">
                                <h2 class="accordion-header" id="heading-pname-' . $ptype_idx . '-' . $pname_idx . '">
                                    <a class="accordion-button ' . ($pname_idx == 0 ? '' : 'collapsed') . '" data-bs-toggle="collapse" href="#' . $pname_collapse_id . '" role="button" aria-expanded="' . ($pname_idx == 0 ? 'true' : 'false') . '" aria-controls="' . $pname_collapse_id . '">
                                        ' . $pname . '
                                    </a>
                                </h2>
                                <div id="' . $pname_collapse_id . '" class="accordion-collapse collapse ' . ($pname_idx == 0 ? 'show' : '') . '" aria-labelledby="heading-pname-' . $ptype_idx . '-' . $pname_idx . '" data-bs-parent="#' . $pname_acc_id . '">
                                    <div class="accordion-body">
                ';
                // Semester tabs (Bootstrap 5)
                $tab_id = 'semester-tabs-' . $programme_id . '-' . uniqid();
                $render['#markup'] .= '<ul class="nav nav-tabs" id="' . $tab_id . '" role="tablist">';
                $ordered_terms = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadTree('semester');
                $tab_idx = 0;
                foreach ($ordered_terms as $term) {
                    $semester_id = $term->tid;
                    if (!empty($semesters[$semester_id])) {
                        $active = $tab_idx == 0 ? 'active' : '';
                        $aria_selected = $tab_idx == 0 ? 'true' : 'false';
                        $render['#markup'] .= '
                            <li class="nav-item" role="presentation">
                                <a class="nav-link ' . $active . '" id="tab-' . $semester_id . '-' . $programme_id . '" data-bs-toggle="tab" href="#tab-content-' . $semester_id . '-' . $programme_id . '" role="tab" aria-controls="tab-content-' . $semester_id . '-' . $programme_id . '" aria-selected="' . $aria_selected . '">' . $term->name . '</a>
                            </li>
                        ';
                        $tab_idx++;
                    }
                }
                $render['#markup'] .= '</ul>';

                // Tab contents
                $render['#markup'] .= '<div class="tab-content">';
                $tab_idx = 0;
                foreach ($ordered_terms as $term) {
                    $semester_id = $term->tid;
                    if (!empty($semesters[$semester_id])) {
                        $active = $tab_idx == 0 ? 'show active' : '';
                        $semester_notes = '';
                        $programme = Node::load($programme_id);
                        if ($programme && $programme->hasField('field_accolade_description') && !$programme->get('field_accolade_description')->isEmpty()) {
                            $semester_notes = $programme->get('field_accolade_description')->value;
                        }
                        $render['#markup'] .= '
                            <div class="tab-pane fade ' . $active . '" id="tab-content-' . $semester_id . '-' . $programme_id . '" role="tabpanel" aria-labelledby="tab-' . $semester_id . '-' . $programme_id . '">
                                ' . self::renderCourseTable($semesters[$semester_id]);
                        if (!empty($semester_notes)) {
                            $render['#markup'] .= '<div class="semester-notes mt-2"><strong>Notes:</strong><br>' . $semester_notes . '</div>';
                        }
                        $render['#markup'] .= '
                            </div>
                        ';
                        $tab_idx++;
                    }
                }
                $render['#markup'] .= '</div>'; // .tab-content

                $render['#markup'] .= '
                            </div>
                        </div>
                    </div>
                ';
                $pname_idx++;
            }
        }
        $render['#markup'] .= '</div>'; // .accordion (Programme Name)
        $render['#markup'] .= '
                    </div>
                </div>
            </div>
        ';
        $ptype_idx++;
    }
    $render['#markup'] .= '</div>'; // .accordion (Programme Type)
} else {
    $render['#markup'] = '<p>' . t('No courses found for the selected department(s).') . '</p>';
}
return $render;
    }

    /**
     * Get courses grouped by semester for a given programme node ID.
     *
     * @param int $programme_nid
     *   The node ID of the Academic Programme.
     * @param string $view_mode
     *   'accordion' (default) or 'tabs'
     *
     * @return array
     *   Render array of semester-wise courses.
     */
    public static function getSemesterWiseCourses($programme_nid, $view_mode = 'accordion') {
        $result = [];

        // Get the programme node to find its department.
        $programme = Node::load($programme_nid);
        if (!$programme || !$programme->hasField('field_department_name') || $programme->get('field_department_name')->isEmpty()) {
            return [
                '#markup' => '<p>' . t('No department found for this programme.') . '</p>',
            ];
        }
        $department_nid = $programme->get('field_department_name')->target_id;

        // Query Academic Courses linked to this programme AND this department.
        $nids = \Drupal::entityQuery('node')
            ->condition('type', 'academic_course')
            ->condition('status', 1)
            ->condition('field_programme_name', $programme_nid)
            ->condition('field_department_name', $department_nid) // Only courses offered by this department
            ->accessCheck(TRUE)
            ->execute();

        if (!empty($nids)) {
            $courses = Node::loadMultiple($nids);
            foreach ($courses as $course) {
                if ($course->hasField('field_semester') && !$course->get('field_semester')->isEmpty()) {
                    foreach ($course->get('field_semester')->getValue() as $item) {
                        $semester_id = $item['target_id'];

                        $subject_code = $course->hasField('field_subject_code') && !$course->get('field_subject_code')->isEmpty()
                            ? $course->get('field_subject_code')->value
                            : 'N/A';

                        $field_l = $course->hasField('field_l') && !$course->get('field_l')->isEmpty()
                            ? $course->get('field_l')->value
                            : 'N/A';

                        $field_t = $course->hasField('field_t') && !$course->get('field_t')->isEmpty()
                            ? $course->get('field_t')->value
                            : 'N/A';

                        $field_p = $course->hasField('field_p') && !$course->get('field_p')->isEmpty()
                            ? $course->get('field_p')->value
                            : 'N/A';

                        $field_c = $course->hasField('field_c') && !$course->get('field_c')->isEmpty()
                            ? $course->get('field_c')->value
                            : 'N/A';

                        $course_link = $course->toUrl()->toString();
                        $course_link_with_programme = $course_link . '/?pid=' . $programme_nid;

                        $result[$semester_id][] = [
                            'title' => $course->label(),
                            'link' => $course_link_with_programme,
                            'subject_code' => $subject_code,
                            'field_l' => $field_l,
                            'field_t' => $field_t,
                            'field_p' => $field_p,
                            'field_c' => $field_c,
                            'show_detail_page' => $course->hasField('field_show_detail_page') && !$course->get('field_show_detail_page')->isEmpty()
                                ? $course->get('field_show_detail_page')->value
                                : '',
                        ];
                    }
                }
            }
        }

        // Only show semesters that have courses for this department.
        $ordered_terms = \Drupal::entityTypeManager()
            ->getStorage('taxonomy_term')
            ->loadTree('semester');

        $sorted_result = [];
        foreach ($ordered_terms as $term) {
            if (isset($result[$term->tid])) {
                $sorted_result[$term->tid] = $result[$term->tid];
            }
        }

        // Build the render array.
        if (!empty($sorted_result)) {
            if ($view_mode === 'tabs') {
                $tab_id = 'programme-courses-tabs-' . $programme_nid;
                $render = [
                    '#markup' => '<div id="' . $tab_id . '">',
                ];

                $render['#markup'] .= '<ul class="nav nav-tabs" role="tablist">';
                $is_first = TRUE;
                foreach ($sorted_result as $semester_id => $courses) {
                    $semester_label = Term::load($semester_id)->label();
                    $active = $is_first ? 'active' : '';
                    $aria_selected = $is_first ? 'true' : 'false';
                    $render['#markup'] .= '
                        <li class="nav-item" role="presentation">
                            <a class="nav-link ' . $active . '" id="tab-' . $semester_id . '" data-bs-toggle="tab" data-bs-target="#tab-content-' . $semester_id . '-' . $programme_nid . '" type="button" role="tab" aria-controls="tab-content-' . $semester_id . '-' . $programme_nid . '" aria-selected="' . $aria_selected . '">' . $semester_label . '</a>
                        </li>
                    ';
                    $is_first = FALSE;
                }
                $render['#markup'] .= '</ul>';

                $render['#markup'] .= '<div class="tab-content">';
                $is_first = TRUE;
                foreach ($sorted_result as $semester_id => $courses) {
                    $active = $is_first ? 'show active' : '';
                    $render['#markup'] .= '<div class="tab-pane fade ' . $active . '" id="tab-content-' . $semester_id . '-' . $programme_nid . '" role="tabpanel" aria-labelledby="tab-' . $semester_id . '">';
                    $render['#markup'] .= self::renderCourseTable($courses);
                    $render['#markup'] .= '</div>';
                    $is_first = FALSE;
                }
                $render['#markup'] .= '</div>'; // .tab-content
                $render['#markup'] .= '</div>'; // #programme-courses-tabs

            } else {
                $accordion_id = 'programme-courses-accordion-' . $programme_nid;
                $render = [
                    '#markup' => '<div id="' . $accordion_id . '">',
                ];

                $is_first = TRUE;
                foreach ($sorted_result as $semester_id => $courses) {
                    $semester_label = Term::load($semester_id)->label();
                    $semester_collapse_id = 'semester-' . $semester_id . '-' . $programme_nid;
                    $show = $is_first ? 'show' : '';
                    $render['#markup'] .= '
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="heading-' . $semester_collapse_id . '">
                                <button class="accordion-button ' . ($is_first ? '' : 'collapsed') . '" type="button" data-bs-toggle="collapse" data-bs-target="#collapse-' . $semester_collapse_id . '" aria-expanded="' . ($is_first ? 'true' : 'false') . '" aria-controls="collapse-' . $semester_collapse_id . '">
                                    ' . $semester_label . '
                                </button>
                            </h2>
                            <div id="collapse-' . $semester_collapse_id . '" class="accordion-collapse collapse ' . $show . '" aria-labelledby="heading-' . $semester_collapse_id . '" data-bs-parent="#' . $accordion_id . '">
                                <div class="accordion-body">
                                    ' . self::renderCourseTable($courses) . '
                                </div>
                            </div>
                        </div>
                    ';
                    $is_first = FALSE;
                }
                $render['#markup'] .= '</div>'; // .accordion
            }
        } else {
            $render = [
                '#markup' => '<p>' . t('No courses found for this programme.') . '</p>',
            ];
        }
        return $render;
    }

    /**
     * Helper to render the course table.
     */
    private static function renderCourseTable($courses) {
        $total_l = $total_t = $total_p = $total_c = 0;
        $output = '
            <table class="course-table table table-bordered">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Course Title</th>
                        <th>L</th>
                        <th>T</th>
                        <th>P</th>
                        <th>C</th>
                    </tr>
                </thead>
                <tbody>
        ';
        foreach ($courses as $course) {
            $total_l += is_numeric($course['field_l']) ? $course['field_l'] : 0;
            $total_t += is_numeric($course['field_t']) ? $course['field_t'] : 0;
            $total_p += is_numeric($course['field_p']) ? $course['field_p'] : 0;
            $total_c += is_numeric($course['field_c']) ? $course['field_c'] : 0;

            // Only link if show_detail_page is not 'no'
            $show_detail = strtolower(trim($course['show_detail_page']));
            $title_html = ($show_detail !== 'no')
                ? '<a href="' . $course['link'] . '">' . $course['title'] . '</a>'
                : $course['title'];

            $output .= '
                <tr>
                    <td>' . $course['subject_code'] . '</td>
                    <td>' . $title_html . '</td>
                    <td>' . $course['field_l'] . '</td>
                    <td>' . $course['field_t'] . '</td>
                    <td>' . $course['field_p'] . '</td>
                    <td>' . $course['field_c'] . '</td>
                </tr>
            ';
        }
        $output .= '
                <tr>
                    <td colspan="2"><strong>Total</strong></td>
                    <td><strong>' . $total_l . '</strong></td>
                    <td><strong>' . $total_t . '</strong></td>
                    <td><strong>' . $total_p . '</strong></td>
                    <td><strong>' . $total_c . '</strong></td>
                </tr>
                </tbody>
            </table>
        ';
        return $output;
    }
}
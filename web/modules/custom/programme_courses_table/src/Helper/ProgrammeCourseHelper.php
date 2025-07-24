<?php

namespace Drupal\programme_courses_table\Helper;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\node\Entity\Node;
use Drupal\taxonomy\Entity\Term;

/**
 * Provides helper methods to fetch semester-wise courses.
 */
class ProgrammeCourseHelper
{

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
    public static function getSemesterWiseCourses($programme_nid, $view_mode = 'accordion')
    {
        $result = [];

        // Query Academic Courses linked to this programme.
        $nids = \Drupal::entityQuery('node')
            ->condition('type', 'academic_course')
            ->condition('status', 1)
            ->condition('field_programme_name', $programme_nid)
            ->accessCheck(TRUE) // Ensure access permissions are checked.
            ->execute();

        if (!empty($nids)) {
            $courses = Node::loadMultiple($nids);
            foreach ($courses as $course) {
                if ($course->hasField('field_semester') && !$course->get('field_semester')->isEmpty()) {
                    foreach ($course->get('field_semester')->getValue() as $item) {
                        $semester_id = $item['target_id'];

                        // Fetch additional fields.
                        $programme_type = $course->hasField('field_programme_type') && !$course->get('field_programme_type')->isEmpty()
                            ? Term::load($course->get('field_programme_type')->target_id)->label()
                            : 'N/A';

                        $references = $course->hasField('field_references') && !$course->get('field_references')->isEmpty()
                            ? $course->get('field_references')->value
                            : 'N/A';

                        $subject_code = $course->hasField('field_subject_code') && !$course->get('field_subject_code')->isEmpty()
                            ? $course->get('field_subject_code')->value
                            : 'N/A';

                        $syllabus = $course->hasField('body') && !$course->get('body')->isEmpty()
                            ? $course->get('body')->value
                            : 'N/A';

                        $text_books = $course->hasField('field_text_books') && !$course->get('field_text_books')->isEmpty()
                            ? $course->get('field_text_books')->value
                            : 'N/A';

                        // Fetch new fields.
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

                        // Generate the course link with the programme ID as a path segment.
                        $course_link = $course->toUrl()->toString();
                        $programme_id = $programme_nid; // Current programme ID.
                        $course_link_with_programme = $course_link . '/?pid=' . $programme_id;

                        // Get show_detail_page value.
                        $show_detail_page = $course->hasField('field_show_detail_page') && !$course->get('field_show_detail_page')->isEmpty()
                            ? $course->get('field_show_detail_page')->value
                            : '';

                        $result[$semester_id][] = [
                            'title' => $course->label(),
                            'link' => $course_link_with_programme, // Updated link with programme ID in the path.
                            'programme_type' => $programme_type,
                            'references' => $references,
                            'subject_code' => $subject_code,
                            'syllabus' => $syllabus,
                            'text_books' => $text_books,
                            'field_l' => $field_l,
                            'field_t' => $field_t,
                            'field_p' => $field_p,
                            'field_c' => $field_c,
                            'show_detail_page' => $show_detail_page,
                        ];
                    }
                }
            }
        }

        // Sort $result by taxonomy term order.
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
                // Bootstrap 5 Tabs Markup
                $tab_id = 'programme-courses-tabs';
                $render = [
                    '#markup' => '<div id="' . $tab_id . '">',
                ];

                // Tab headers (Bootstrap 5: use <button> and data-bs-toggle/data-bs-target)
                $render['#markup'] .= '<ul class="nav nav-tabs" role="tablist">';
                $is_first = TRUE;
                foreach ($sorted_result as $semester_id => $courses) {
                    $semester_label = \Drupal\taxonomy\Entity\Term::load($semester_id)->label();
                    $active = $is_first ? 'active' : '';
                    $aria_selected = $is_first ? 'true' : 'false';
                    $render['#markup'] .= '
                        <li class="nav-item" role="presentation">
                            <a class="nav-link ' . $active . '" id="tab-' . $semester_id . '" data-bs-toggle="tab" data-bs-target="#tab-content-' . $semester_id . '" type="button" role="tab" aria-controls="tab-content-' . $semester_id . '" aria-selected="' . $aria_selected . '">' . $semester_label . '</a>
                        </li>
                    ';
                    $is_first = FALSE;
                }
                $render['#markup'] .= '</ul>';

                // Tab contents
                $render['#markup'] .= '<div class="tab-content">';
                $is_first = TRUE;
                foreach ($sorted_result as $semester_id => $courses) {
                    $active = $is_first ? 'show active' : '';
                    $render['#markup'] .= '<div class="tab-pane fade ' . $active . '" id="tab-content-' . $semester_id . '" role="tabpanel" aria-labelledby="tab-' . $semester_id . '">';
                    
                    // Table markup (same as accordion)
                    $total_l = $total_t = $total_p = $total_c = 0;
                    $render['#markup'] .= '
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
                        $show_detail = strtolower(trim($course['show_detail_page']));
                        $title_html = ($show_detail !== 'no')
                            ? '<a href="' . $course['link'] . '">' . $course['title'] . '</a>'
                            : $course['title'];
                        $render['#markup'] .= '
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
                    $render['#markup'] .= '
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
                    $render['#markup'] .= '</div>';
                    $is_first = FALSE;
                }
                $render['#markup'] .= '</div>'; // .tab-content
                $render['#markup'] .= '</div>'; // #programme-courses-tabs

            } else {
                // ...existing accordion markup...
                $accordion_id = 'programme-courses-accordion'; // Unique ID for the accordion.
                $render = [
                    '#markup' => '<div id="' . $accordion_id . '">',
                ];

                $is_first = TRUE; // Flag to track the first semester.
                foreach ($sorted_result as $semester_id => $courses) {
                    $semester_label = \Drupal\taxonomy\Entity\Term::load($semester_id)->label();
                    $semester_collapse_id = 'semester-' . $semester_id;

                    $render['#markup'] .= '
                        <div class="field--name-field-profile-image-and-text">
                            <div class="field__item course-demester-accordion-item">
                                <div class="field field--name-field-accordion-heading field--type-string field--label-hidden field__item ' . ($is_first ? 'open' : '') . '">
                                    ' . $semester_label . '
                                </div>
                                <div id="' . $semester_collapse_id . '" class="field field--name-field-accordion-body field--type-entity-reference-revisions field--label-hidden field__item ' . ($is_first ? 'first-one' : '') . '" >
                        ';

                    // Initialize totals.
                    $total_l = 0;
                    $total_t = 0;
                    $total_p = 0;
                    $total_c = 0;

                    // Add course details in a table format.
                    $render['#markup'] .= '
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
                        // Accumulate totals.
                        $total_l += is_numeric($course['field_l']) ? $course['field_l'] : 0;
                        $total_t += is_numeric($course['field_t']) ? $course['field_t'] : 0;
                        $total_p += is_numeric($course['field_p']) ? $course['field_p'] : 0;
                        $total_c += is_numeric($course['field_c']) ? $course['field_c'] : 0;

                        $render['#markup'] .= '
                            <tr>
                                <td>' . $course['subject_code'] . '</td>
                                <td><a href="' . $course['link'] . '">' . $course['title'] . '</a></td>
                                <td>' . $course['field_l'] . '</td>
                                <td>' . $course['field_t'] . '</td>
                                <td>' . $course['field_p'] . '</td>
                                <td>' . $course['field_c'] . '</td>
                            </tr>
                        ';
                    }

                    // Add the Total row.
                    $render['#markup'] .= '
                            <tr>
                                <td colspan="2"><strong>Total</strong></td>
                                <td><strong>' . $total_l . '</strong></td>
                                <td><strong>' . $total_t . '</strong></td>
                                <td><strong>' . $total_p . '</strong></td>
                                <td><strong>' . $total_c . '</strong></td>
                            </tr>
                    ';

                    $render['#markup'] .= '
                            </tbody>
                        </table>
                    ';

                    $render['#markup'] .= '
                                </div>
                            </div>
                        </div>
                    ';

                    $is_first = FALSE; // Set to FALSE after the first iteration.
                }

                $render['#markup'] .= '</div>'; // Close the accordion container.
            }
        } else {
            $render = [
                '#markup' => '<p>' . new TranslatableMarkup('No courses found for this programme.') . '</p>',
            ];
        }

        return $render;
    }

    /**
     * Get readable semester labels from IDs.
     *
     * @param array $semester_ids
     *   Array of taxonomy term IDs.
     *
     * @return array
     *   Semester ID => Label mapping.
     */
    public static function getSemesterLabels(array $semester_ids)
    {
        $labels = [];
        foreach ($semester_ids as $tid) {
            if ($term = Term::load($tid)) {
                $labels[$tid] = $term->label();
            }
        }
        return $labels;
    }
}

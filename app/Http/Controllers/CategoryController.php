<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserCatgory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use App\Facades\UtilityFacades;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
            $categories = Category::get();
            $categoryTree = UtilityFacades::getChildreCategory($categories);
            return view('admin.category.index', compact('categoryTree'));
        
    }


    public function create()
    {
            $categories = Category::get();
            $categoryTree = UtilityFacades::buildCategoryTree($categories);
            $settings = UtilityFacades::getCompanyAllSettings();
            return view('admin.category.create', compact('settings', 'categoryTree'));
    
    }

    public function store(Request $request)
    {
        $user = Auth::user();
            $validation = Validator::make($request->all(), [
                'category_name' => 'required',
                'color' => 'required',
            ]);

            if ($validation->fails()) {
                $message = $validation->getMessageBag()->first();
                return redirect()->back()->with('error', __($message));
            }

            $category = new Category();
            $category->name = $request->category_name;
            $slug = UtilityFacades::generateUniqueSlug($category->name, $category);
            $category->color = $request->color;
            $category->slug = $slug;
            $category->parent_id = $request->parent_id ?? 0;
            $category->created_by = UtilityFacades::creatorId();
            $category->save();
            return redirect()->route('categorias')->with('success', __('Category created successfully'));
    }

    public function edit($id)
    {
            $category = Category::find($id);
            if ($category) {
                $categories = Category::get();
                $categoryTree = UtilityFacades::buildCategoryTree($categories);
                $settings = UtilityFacades::getCompanyAllSettings();
                return view('admin.category.edit', compact('categories', 'categoryTree', 'settings', 'category'));
            } else {
                return response()->json(['error' => 'Category Not Found.'], 401);
            }

    }


    public function update(Request $request, $id)
    {
            $category = Category::find($id);
            if ($category) {
                $validation = Validator::make($request->all(), [
                    'category_name' => 'required',
                    'color' => 'required',
                ]);

                if ($validation->fails()) {
                    $message = $validation->getMessageBag()->first();
                    return redirect()->back()->with('error', __($message));
                }

                $category->name = $request->category_name;
                $category->color = $request->color;
                $category->parent_id = $request->parent_id ?? 0;
                $category->save();
                return redirect()->route('categorias')->with('success', __('Category Updated successfully'));
            } else {
                return redirect()->back()->with('error', 'Category Not Found.');
            }

    }
    public function destroy($id)
    {
            $category = Category::find($id);
            if ($category) {
                $checkChild = Category::where('parent_id', $category->id)->count();
                if ($checkChild > 0) {
                    return redirect()->route('categorias')->with('error', __('Please Delete The SubCategory Of ' . $category->name . ' Category.'));                    
                }
                $checkTicket = Ticket::where('category_id', $category->id)->count();
                if ($checkTicket > 0) {
                    return redirect()->route('categorias')->with('error', __('Please Delete The Ticket Of ' . $category->name . ' Category.'));                    
                }
                $category->delete();
                return redirect()->back()->with('success', 'Category Deleted Successfully.');
            } else {
                return redirect()->back()->with('error', 'Category Not Found.');
            }
       
    }
}

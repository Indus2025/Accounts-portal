import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AddadditionalexpenseComponent } from './addadditionalexpense.component';

describe('AddinternalexpenseComponent', () => {
  let component: AddadditionalexpenseComponent;
  let fixture: ComponentFixture<AddadditionalexpenseComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ AddadditionalexpenseComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(AddadditionalexpenseComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
